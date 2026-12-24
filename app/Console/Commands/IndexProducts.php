<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Support\Search\ProductIndexer;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Client\RequestException;
use Laravel\Ai\Exceptions\AiException;

class IndexProducts extends Command
{
    /**
     * Products per request to the provider.
     */
    protected const int CHUNK = 25;

    /**
     * @var string
     */
    protected $signature = 'chat:index';

    /**
     * @var string
     */
    protected $description = 'Bring the search vectors of all products up to date (new and changed texts only)';

    public function handle(ProductIndexer $indexer): int
    {
        if (! ProductIndexer::isEnabled()) {
            $this->components->error('Set VOYAGE_AI_KEY first: vectors are made by Voyage AI.');

            return self::FAILURE;
        }

        $indexed = 0;

        try {
            Product::query()->chunkById(self::CHUNK, function (Collection $products) use ($indexer, &$indexed): void {
                $indexed += $indexer->index($products);
                $this->components->twoColumnDetail("Products up to #{$products->last()->id}", "{$indexed} texts");
            });
        } catch (AiException|RequestException $exception) {
            $this->components->error("{$exception->getMessage()} Run the command again to go on from here.");

            return self::FAILURE;
        }

        $this->components->info("Indexed {$indexed} new or changed texts.");

        return self::SUCCESS;
    }
}
