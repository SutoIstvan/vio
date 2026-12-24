<?php

namespace App\Console\Commands;

use App\Ai\Agents\ShopAssistant;
use App\Enums\Locale;
use App\Models\Product;
use App\Support\Chat\ChatBudget;
use App\Support\Chat\ChatTurn;
use App\Support\Chat\ProductMarkers;
use App\Support\Search\ProductFinder;
use Closure;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Concurrency;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Ai\Responses\Data\ToolResult;
use Throwable;

/**
 * Asks the assistant the control questions (resources/chat/questions.php)
 * and checks the answers. Run it before changing the model, the prompt or
 * the search. It spends real money: a cent or so with a small model.
 *
 * @phpstan-type Question array{locale: string, question: string, expect: list<string>}
 * @phpstan-type Answer array{text: string, shown: list<string>, calls: list<string>, prices: list<string>, withoutVectors: bool, cost: int, seconds: float, error: string|null}
 */
class EvaluateChat extends Command
{
    /**
     * Questions asked at the same time, each in its own process.
     */
    protected const int PARALLEL = 5;

    /**
     * @var string
     */
    protected $signature = 'chat:eval
        {--model= : Model to try instead of the configured one}
        {--effort= : Reasoning effort to try instead of the configured one}
        {--only= : Ask only the questions containing this text}
        {--show : Print every answer, not only the failed ones}';

    /**
     * @var string
     */
    protected $description = 'Ask the shop assistant the control questions and check its answers (spends money)';

    public function handle(): int
    {
        $model = (string) ($this->option('model') ?: config('chat.model'));
        $effort = (string) ($this->option('effort') ?: config('chat.reasoning_effort'));

        /** @var list<Question> $all */
        $all = require resource_path('chat/questions.php');

        $questions = collect($all)
            ->filter(fn (array $question): bool => str_contains($question['question'], (string) $this->option('only')))
            ->values();

        $this->components->info("{$questions->count()} questions to {$model}, effort {$effort}");

        $answers = $questions->chunk(self::PARALLEL)->flatMap(fn (Collection $chunk): array => Concurrency::driver('process')->run(
            $chunk->map(fn (array $question): Closure => self::task($question, $model, $effort))->values()->all(),
        ))->values();

        $failed = 0;

        foreach ($questions as $index => $question) {
            $problems = self::problemsWith($answers[$index], $question);
            $failed += $problems === [] ? 0 : 1;

            if ($problems !== [] || $this->option('show')) {
                $this->printAnswer($question, $answers[$index], $problems);
            }
        }

        $seconds = $answers->pluck('seconds')->sort()->values();

        $this->components->twoColumnDetail('Passed', ($questions->count() - $failed)." of {$questions->count()}");
        $this->components->twoColumnDetail('Searched without vectors', $answers->where('withoutVectors', true)->count().' questions');
        $this->components->twoColumnDetail('Cost', '$'.number_format($answers->sum('cost') / 1_000_000, 4));
        $this->components->twoColumnDetail('Seconds per answer', "median {$seconds->median()}, longest {$seconds->last()}");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * A closure on lines of its own: two on one line can't be told apart
     * when they are sent to another process.
     *
     * @param  Question  $question
     * @return Closure(): Answer
     */
    protected static function task(array $question, string $model, string $effort): Closure
    {
        return static function () use ($question, $model, $effort): array {
            return EvaluateChat::answerTo($question, $model, $effort);
        };
    }

    /**
     * @param  Question  $question
     * @return Answer
     */
    public static function answerTo(array $question, string $model, string $effort): array
    {
        config(['chat.reasoning_effort' => $effort]);
        app()->setLocale($question['locale']);

        $locale = Locale::from($question['locale']);
        $startedAt = microtime(true);

        try {
            $response = (new ShopAssistant(new ChatTurn($locale)))
                ->prompt($question['question'], provider: 'openai', model: $model, timeout: (int) config('chat.timeout'));
        } catch (Throwable $exception) {
            return ['text' => '', 'shown' => [], 'calls' => [], 'prices' => [], 'withoutVectors' => false, 'cost' => 0, 'seconds' => 0.0, 'error' => $exception->getMessage()];
        }

        $ids = ProductMarkers::idsIn($response->text);
        $products = Product::query()->findMany($ids)->keyBy('id');
        $known = $response->toolResults->map(fn (ToolResult $result): string => (string) $result->result)->implode(' ').' '.$question['question'];

        return [
            'text' => $response->text,
            // An ID no product has stays a number: it matches no expectation.
            'shown' => array_map(fn (int $id): string => (string) ($products->get($id)?->translation('slug', Locale::default()) ?? $id), $ids),
            'calls' => array_values($response->toolCalls->map(fn (ToolCall $call): string => $call->name.' '.json_encode($call->arguments, JSON_UNESCAPED_UNICODE))->all()),
            'prices' => array_values(array_diff(self::pricesIn($response->text), self::pricesIn($known))),
            'withoutVectors' => ProductFinder::isWithoutVectors(),
            'cost' => ChatBudget::cost($response->usage, $model),
            'seconds' => round(microtime(true) - $startedAt, 1),
            'error' => null,
        ];
    }

    /**
     * @param  Answer  $answer
     * @param  Question  $question
     * @return list<string>
     */
    protected static function problemsWith(array $answer, array $question): array
    {
        if ($answer['error'] !== null) {
            return ["no answer: {$answer['error']}"];
        }

        $problems = [];
        $first = $answer['shown'][0] ?? null;

        if ($question['expect'] !== [] && $first === null) {
            $problems[] = 'shows no product';
        } elseif ($question['expect'] !== [] && ! in_array($first, $question['expect'], true)) {
            $problems[] = "shows {$first} first";
        }

        if ($answer['prices'] !== []) {
            $problems[] = 'prices no tool returned: '.implode(', ', $answer['prices']);
        }

        // The page's language, as the questions are asked in it.
        if (($question['locale'] === 'ru') === (preg_match('/[іїєґ]/iu', $answer['text']) === 1)) {
            $problems[] = 'wrong language';
        }

        return $problems;
    }

    /**
     * Amounts in hryvnias mentioned in a text, without spaces.
     *
     * @return list<string>
     */
    protected static function pricesIn(string $text): array
    {
        preg_match_all('/(\d[\d\s]*(?:,\d+)?)\s*(?:₴|грн|грив|"?price)/u', $text, $matches);

        return array_values(array_unique(array_map(
            fn (string $amount): string => (string) preg_replace('/\s+/u', '', $amount),
            $matches[1],
        )));
    }

    /**
     * @param  Question  $question
     * @param  Answer  $answer
     * @param  list<string>  $problems
     */
    protected function printAnswer(array $question, array $answer, array $problems): void
    {
        $this->newLine();
        $this->line(($problems === [] ? '<info>ok</info>     ' : '<error>failed</error> ').$question['question']);

        foreach ([...$problems, ...($question['expect'] === [] ? ['nothing suitable: read whether it says so'] : [])] as $note) {
            $this->line("       ! {$note}");
        }

        foreach ($answer['calls'] as $call) {
            $this->line("       > {$call}");
        }

        $this->line('       '.str_replace("\n", "\n       ", $answer['text']));
    }
}
