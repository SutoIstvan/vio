<?php

namespace App\Jobs;

use App\Models\Product;
use App\Support\Search\ProductIndexer;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Refreshes a product's vectors after a change. One save touches a product
 * several times (fields, packs, characteristics): the job waits a little
 * and runs once for all of them.
 */
class EmbedProduct implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public const int DELAY_SECONDS = 10;

    public int $tries = 5;

    /**
     * Seconds the lock lives if the job never starts.
     */
    public int $uniqueFor = 3600;

    public function __construct(public int $productId)
    {
        $this->afterCommit();
        $this->delay(self::DELAY_SECONDS);
    }

    public function uniqueId(): string
    {
        return (string) $this->productId;
    }

    /**
     * Longer than a minute from the second try on: the provider's limits
     * are counted per minute.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [30, 90, 300, 900];
    }

    public function handle(ProductIndexer $indexer): void
    {
        $products = Product::query()->whereKey($this->productId)->get();

        if ($products->isNotEmpty() && ProductIndexer::isEnabled()) {
            $indexer->index($products);
        }
    }
}
