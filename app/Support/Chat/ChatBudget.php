<?php

namespace App\Support\Chat;

use App\Models\ChatUsageDay;
use Laravel\Ai\Responses\Data\TextUsage;

/**
 * Keeps the assistant within its daily budget: counts the cost of every
 * answer and says when the day's money is spent.
 */
class ChatBudget
{
    public function isSpent(): bool
    {
        $spent = (int) ChatUsageDay::query()->where('date', today()->toDateString())->value('cost_micros');

        return $spent >= (int) round((float) config('chat.daily_budget') * 1_000_000);
    }

    public function record(TextUsage $usage, string $model): void
    {
        $day = ChatUsageDay::query()->firstOrCreate(['date' => today()->toDateString()]);

        // Added up in the database: answers may end at the same moment.
        $day->incrementEach([
            'answers' => 1,
            'input_tokens' => $usage->inputTokens,
            'cached_tokens' => (int) $usage->cacheReadInputTokens,
            'output_tokens' => $usage->outputTokens,
            'cost_micros' => self::cost($usage, $model),
        ]);
    }

    /**
     * In millionths of a US dollar: prices per million tokens are exactly
     * that per token.
     */
    public static function cost(TextUsage $usage, string $model): int
    {
        /** @var array<string, array{input: float, cache_write: float, cache_read: float, output: float}> $prices */
        $prices = config('chat.prices');
        $price = $prices[$model] ?? collect($prices)->sortByDesc('output')->first();

        return (int) ceil(
            $usage->uncachedInputTokens() * $price['input']
            + (int) $usage->cacheWriteInputTokens * $price['cache_write']
            + (int) $usage->cacheReadInputTokens * $price['cache_read']
            + $usage->outputTokens * $price['output']
        );
    }
}
