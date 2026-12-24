<?php

use App\Jobs\EmbedProduct;
use App\Models\ProductEmbedding;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Ai\Embeddings;

/**
 * Switches the vectors on after the test's products exist, so that only
 * what follows is indexed.
 */
function enableVectors(): void
{
    config(['chat.vectors.enabled' => true, 'chat.vectors.dimensions' => 4]);
    Http::preventStrayRequests();
}

test('the command embeds every language version once', function () {
    describedProduct('Кава');
    describedProduct('Лише українською', attributes: ['name' => ['uk' => 'Лише українською'], 'slug' => ['uk' => 'lyshe-ukrainskoiu']]);
    enableVectors();
    $sent = [];
    Embeddings::fake(function ($prompt) use (&$sent): null {
        $sent[] = count($prompt);

        return null;
    });

    $this->artisan('chat:index')->assertSuccessful();
    $this->artisan('chat:index')->assertSuccessful();

    expect($sent)->toBe([3])
        ->and(ProductEmbedding::query()->count())->toBe(3);
});

test('the command fails without a key', function () {
    $this->artisan('chat:index')->assertFailed();
});

test('a product changed in the shop is embedded again', function () {
    $product = describedProduct('Кава');
    enableVectors();
    Queue::fake([EmbedProduct::class]);

    $product->update(['description' => ['uk' => 'Новий опис']]);

    Queue::assertPushed(EmbedProduct::class, fn (EmbedProduct $job): bool => $job->productId === $product->id);
});

test('nothing is queued while vectors are off', function () {
    Queue::fake([EmbedProduct::class]);

    describedProduct('Кава');

    Queue::assertNotPushed(EmbedProduct::class);
});

test('only the changed language is sent again, and a removed one is forgotten', function () {
    $product = describedProduct('Кава');
    enableVectors();
    $sent = [];
    Embeddings::fake(function ($prompt) use (&$sent): null {
        $sent[] = $prompt->inputs;

        return null;
    });
    EmbedProduct::dispatchSync($product->id);

    $product->update(['short_description' => ['uk' => 'Горіх', 'ru' => null]]);

    expect($sent)->toHaveCount(2)
        ->and($sent[1])->toHaveCount(1)
        ->and($sent[1][0])->toContain('Горіх');

    $product->update(['name' => ['uk' => 'Кава', 'ru' => null]]);

    expect(ProductEmbedding::query()->pluck('locale')->map->value->all())->toBe(['uk']);
});
