<?php

namespace App\Support\Chat;

use App\Ai\Agents\ShopAssistant;
use Generator;
use Laravel\Ai\Responses\Data\TextUsage;
use Laravel\Ai\Streaming\Events\Error;
use Laravel\Ai\Streaming\Events\StreamEnd;
use Laravel\Ai\Streaming\Events\StreamEvent;
use Laravel\Ai\Streaming\Events\TextDelta;
use Laravel\Ai\Streaming\Events\ToolCall;
use Laravel\Ai\Streaming\Events\ToolResult;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * An answer of the assistant as server-sent events for the chat panel
 * (resources/js/hooks/use-chat.ts):
 *
 * - status {tool}: what it is doing now;
 * - text {delta}: the next piece of the answer;
 * - products [cards]: products the answer may show by [[product:ID]];
 * - cart {type, …}: a change of the cart for the browser to make;
 * - done {} or error {reason}: always the last one.
 */
class ChatStream
{
    /**
     * Longer than any answer takes: steps of the model and its tools.
     */
    protected const int TIME_LIMIT = 300;

    public function __construct(protected ChatBudget $budget) {}

    /**
     * @param  callable(): void  $onFinish
     */
    public function response(ShopAssistant $assistant, string $message, callable $onFinish): StreamedResponse
    {
        return response()->stream(function () use ($assistant, $message, $onFinish): void {
            // An answer is finished and stored even if the buyer closed the
            // chat: it is paid for, and the conversation stays whole.
            ignore_user_abort(true);
            set_time_limit(self::TIME_LIMIT);

            try {
                foreach ($this->events($assistant, $message) as [$event, $data]) {
                    if (connection_aborted() === 0) {
                        $this->send($event, $data);
                    }
                }
            } finally {
                $onFinish();
            }
        }, headers: [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-transform',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * @return Generator<int, array{0: string, 1: array<array-key, mixed>}>
     */
    protected function events(ShopAssistant $assistant, string $message): Generator
    {
        $model = (string) config('chat.model');
        $usage = new TextUsage;
        $hasText = false;
        $toolsRan = false;

        try {
            foreach ($assistant->stream($message, provider: 'openai', model: $model, timeout: (int) config('chat.timeout')) as $event) {
                if ($event instanceof TextDelta) {
                    // Text before and after tools are separate paragraphs, as in the stored answer.
                    yield ['text', ['delta' => ($hasText && $toolsRan ? "\n\n" : '').$event->delta]];

                    $hasText = $hasText || trim($event->delta) !== '';
                    $toolsRan = false;
                } elseif ($event instanceof ToolCall) {
                    yield ['status', ['tool' => $event->toolCall->name]];
                } elseif ($event instanceof ToolResult) {
                    $toolsRan = true;

                    yield from $this->outcomes($assistant->turn);
                } else {
                    $usage = $usage->add($this->usageOf($event));
                }
            }

            // Out of steps or tokens before it said anything.
            yield $hasText ? ['done', []] : ['error', ['reason' => 'empty']];
        } catch (Throwable $exception) {
            report($exception);

            yield ['error', ['reason' => 'unavailable']];
        } finally {
            $this->budget->record($usage, $model);
        }
    }

    /**
     * What the tools have brought up since the last time.
     *
     * @return Generator<int, array{0: string, 1: array<array-key, mixed>}>
     */
    protected function outcomes(ChatTurn $turn): Generator
    {
        $cards = ProductMarkers::cards($turn->takeProductIds(), $turn->locale);

        if ($cards !== []) {
            yield ['products', $cards];
        }

        foreach ($turn->takeCartActions() as $action) {
            yield ['cart', $action];
        }
    }

    protected function usageOf(StreamEvent $event): TextUsage
    {
        return match (true) {
            $event instanceof StreamEnd => $event->usage,
            $event instanceof Error => $event->usage ?? new TextUsage,
            default => new TextUsage,
        };
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    protected function send(string $event, array $data): void
    {
        echo "event: {$event}\n";
        echo 'data: '.json_encode($data === [] ? (object) [] : $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n\n";

        if (ob_get_level() > 0) {
            ob_flush();
        }

        flush();
    }
}
