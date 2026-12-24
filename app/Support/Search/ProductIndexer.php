<?php

namespace App\Support\Search;

use App\Enums\Locale;
use App\Models\Product;
use App\Models\ProductEmbedding;
use Illuminate\Database\Eloquent\Collection;
use Laravel\Ai\Embeddings;

/**
 * Keeps the vectors of products (ProductEmbedding) in step with their
 * texts. Unchanged texts are never sent again.
 */
class ProductIndexer
{
    /**
     * Whether a key for the embeddings is configured.
     */
    public static function isEnabled(): bool
    {
        return (bool) config('chat.vectors.enabled');
    }

    /**
     * @param  Collection<int, Product>  $products
     * @return int The number of texts sent to the provider.
     */
    public function index(Collection $products): int
    {
        $products->loadMissing(ProductDocument::RELATIONS);

        $known = ProductEmbedding::query()
            ->whereIn('product_id', $products->modelKeys())
            ->get(['id', 'product_id', 'locale', 'content_hash'])
            ->keyBy(fn (ProductEmbedding $embedding): string => "{$embedding->product_id}:{$embedding->locale->value}");

        $pending = [];

        foreach ($products as $product) {
            foreach (Locale::cases() as $locale) {
                $text = ProductDocument::text($product, $locale);
                $embedding = $known->get("{$product->id}:{$locale->value}");

                if ($text === null) {
                    $embedding?->delete();
                } elseif ($embedding?->content_hash !== self::hash($text)) {
                    $pending[] = ['product_id' => $product->id, 'locale' => $locale, 'text' => $text];
                }
            }
        }

        if ($pending === []) {
            return 0;
        }

        $vectors = Embeddings::for(array_column($pending, 'text'))
            ->dimensions((int) config('chat.vectors.dimensions'))
            ->withProviderOptions(['input_type' => 'document'])
            ->generate(config('chat.vectors.provider'), config('chat.vectors.model'))
            ->embeddings;

        foreach ($pending as $index => $entry) {
            ProductEmbedding::query()->updateOrCreate(
                ['product_id' => $entry['product_id'], 'locale' => $entry['locale']],
                ['content_hash' => self::hash($entry['text']), 'embedding' => ProductEmbedding::encode($vectors[$index])],
            );
        }

        return count($pending);
    }

    /**
     * A vector fits only the text, the model and the size it was made with.
     */
    protected static function hash(string $text): string
    {
        return hash('sha256', implode("\n", [
            config('chat.vectors.model'),
            config('chat.vectors.dimensions'),
            $text,
        ]));
    }
}
