<?php

use App\Ai\Agents\ShopAssistant;
use App\Models\Cart;
use App\Models\ChatUsageDay;
use App\Models\ChatVisitor;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Sleep;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Models\Conversation;
use Laravel\Ai\Models\ConversationMessage;
use Laravel\Ai\Prompts\AgentPrompt;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\TextUsage;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Ai\Responses\TextResponse;

/**
 * The events of a streamed answer: [[event, data], …], text joined into one.
 *
 * @return list<array{0: string, 1: array<array-key, mixed>}>
 */
function chatEvents(TestResponse $response): array
{
    $events = [];

    foreach (array_filter(explode("\n\n", $response->streamedContent())) as $block) {
        [$event, $data] = explode("\n", $block, 2);
        $event = substr($event, strlen('event: '));
        $data = json_decode(substr($data, strlen('data: ')), true);

        if ($event === 'text' && ($events[array_key_last($events) ?? -1][0] ?? null) === 'text') {
            $events[array_key_last($events)][1]['delta'] .= $data['delta'];
        } else {
            $events[] = [$event, $data];
        }
    }

    return $events;
}

/**
 * A visitor whose cookie goes with the following requests.
 */
function chatVisitor(): ChatVisitor
{
    $visitor = ChatVisitor::factory()->create();

    test()->withCredentials()->withCookie('chat_visitor', $visitor->token);

    return $visitor;
}

test('an answer is streamed with the cards of the products it shows', function () {
    $product = describedProduct('Горіхова', ['flavor' => ['horikh' => 'Горіх']]);
    ShopAssistant::fake([
        new ToolCall('1', 'search_products', ['query' => 'горіх', 'characteristics' => ['flavor' => ['horikh']]]),
        "Раджу цю каву.\n[[product:{$product->id}]]",
    ]);

    $events = chatEvents($this->postJson('/chat', ['message' => 'кава з горіхом'])->assertOk());

    expect(array_column($events, 0))->toBe(['status', 'products', 'text', 'done'])
        ->and($events[0][1])->toBe(['tool' => 'search_products'])
        ->and($events[1][1][0])->toMatchArray(['id' => $product->id, 'name' => 'Горіхова', 'price' => 42000])
        ->and($events[2][1]['delta'])->toBe("Раджу цю каву.\n[[product:{$product->id}]]");
});

test('the conversation is kept by a cookie and shown again with current cards', function () {
    $product = describedProduct('Кава');
    ShopAssistant::fake(["Ось.\n[[product:{$product->id}]]", 'Так.']);

    $first = $this->postJson('/chat', ['message' => 'порадь каву']);
    chatEvents($first);
    $visitor = ChatVisitor::sole();
    $first->assertCookie('chat_visitor', $visitor->token);

    $this->withCredentials()->withCookie('chat_visitor', $visitor->token);
    chatEvents($this->postJson('/chat', ['message' => 'вона не кисла?']));

    $history = $this->getJson('/chat')->assertOk();

    expect($history->json('messages.*.text'))->toBe(['порадь каву', "Ось.\n[[product:{$product->id}]]", 'вона не кисла?', 'Так.'])
        ->and($history->json('messages.*.role'))->toBe(['user', 'assistant', 'user', 'assistant'])
        ->and($history->json('products.*.id'))->toBe([$product->id]);
});

test('another visitor sees nothing of the conversation', function () {
    ShopAssistant::fake(['Відповідь']);
    chatEvents($this->postJson('/chat', ['message' => 'секрет']));

    chatVisitor();

    $this->getJson('/chat')->assertOk()->assertExactJson(['messages' => [], 'products' => []]);
});

test('starting over deletes only the visitor\'s own conversation', function () {
    ShopAssistant::fake(['Перша', 'Друга']);
    chatEvents($this->postJson('/chat', ['message' => 'чужий']));
    chatVisitor();
    chatEvents($this->postJson('/chat', ['message' => 'мій']));

    $this->deleteJson('/chat')->assertNoContent();

    expect(ConversationMessage::query()->pluck('content')->all())->toBe(['чужий', 'Перша'])
        ->and(Conversation::query()->count())->toBe(1);
});

test('the browser is asked to change the cart, the server does not touch it', function () {
    $variant = describedProduct('Сир')->variants->sole();
    ShopAssistant::fake([new ToolCall('1', 'add_to_cart', ['variant_id' => $variant->id, 'quantity' => 1]), 'Додано.']);

    $events = chatEvents($this->postJson('/chat', ['message' => 'додай сир']));

    expect(collect($events)->firstWhere(0, 'cart')[1])->toBe([
        'type' => 'add', 'variantId' => $variant->id, 'grindId' => null, 'quantity' => 1, 'label' => 'Сир, 250 г',
    ])
        ->and(Cart::query()->count())->toBe(0);
});

test('contacts are taken out before the message is sent or stored', function () {
    ShopAssistant::fake(['Добре']);

    chatEvents($this->postJson('/chat', ['message' => 'мій телефон 067 123 45 67']));

    ShopAssistant::assertPrompted('мій телефон [phone]');
    expect(ConversationMessage::query()->where('role', 'user')->value('content'))->toBe('мій телефон [phone]');
});

test('the assistant knows the language of the page and the product on it', function () {
    $product = describedProduct('Бразилія Серрадо');
    ShopAssistant::fake(['Да']);

    chatEvents($this->postJson('/ru/chat', ['message' => 'подойдёт для турки?', 'product_id' => $product->id]));

    ShopAssistant::assertPrompted(fn (AgentPrompt $prompt): bool => str_contains((string) $prompt->agent->instructions(), 'Language of the page: Russian')
        && str_contains((string) $prompt->agent->instructions(), "\"Бразилія Серрадо\" (ID {$product->id})"));
});

test('a failure of the provider ends in an error the visitor can read nothing from', function () {
    Exceptions::fake();
    ShopAssistant::fake(fn () => throw new ProviderOverloadedException('secret details'));

    $response = $this->postJson('/chat', ['message' => 'привіт']);

    expect(chatEvents($response))->toBe([['error', ['reason' => 'unavailable']]]);
    Exceptions::assertReported(ProviderOverloadedException::class);
});

test('the visitor can ask again after a failure', function () {
    Exceptions::fake();
    chatVisitor();
    ShopAssistant::fake(fn () => throw new ProviderOverloadedException('down'));
    chatEvents($this->postJson('/chat', ['message' => 'привіт']));
    ShopAssistant::fake(['Вітаю']);

    expect(chatEvents($this->postJson('/chat', ['message' => 'привіт'])))->toBe([['text', ['delta' => 'Вітаю']], ['done', []]]);
});

test('answers are counted at the prices of the model', function () {
    config(['chat.model' => 'test-model', 'chat.prices' => [
        'test-model' => ['input' => 2.0, 'cache_write' => 3.0, 'cache_read' => 0.5, 'output' => 10.0],
    ]]);
    // 1000 fresh, 2000 written to the cache, 4000 read from it, 300 out.
    ShopAssistant::fake([new TextResponse('Так', new TextUsage(7000, 300, 4000, 2000), new Meta('openai', 'test-model'))]);

    chatEvents($this->postJson('/chat', ['message' => 'привіт']));

    expect(ChatUsageDay::sole())
        ->answers->toBe(1)
        ->input_tokens->toBe(7000)
        ->cached_tokens->toBe(4000)
        ->output_tokens->toBe(300)
        ->cost_micros->toBe(2000 + 6000 + 2000 + 3000);
});

test('the assistant rests once the budget of the day is spent', function () {
    config(['chat.daily_budget' => 1.5]);
    ChatUsageDay::query()->forceCreate(['date' => today()->toDateString(), 'cost_micros' => 1_500_000]);
    ShopAssistant::fake(['Вітаю']);

    $this->postJson('/chat', ['message' => 'привіт'])->assertStatus(503)->assertExactJson(['reason' => 'resting']);
    ShopAssistant::assertNeverPrompted();

    $this->travel(1)->days();
    $this->postJson('/chat', ['message' => 'привіт'])->assertOk();
});

test('messages are limited per visitor and per address', function (array $limits) {
    config(['chat.limits' => [...config('chat.limits'), ...$limits]]);
    ShopAssistant::fake(['Раз', 'Два', 'Три']);

    chatVisitor();
    chatEvents($this->postJson('/chat', ['message' => 'раз'])->assertOk());
    chatEvents($this->postJson('/chat', ['message' => 'два'])->assertOk());

    $this->postJson('/chat', ['message' => 'три'])->assertTooManyRequests();
})->with([
    'a minute' => [['messages_per_minute' => 2]],
    'a day' => [['messages_per_day' => 2]],
    'an address' => [['messages_per_ip_per_day' => 2]],
]);

test('a question waits for the answer before it and gives up politely', function () {
    $visitor = chatVisitor();
    Cache::lock("chat.answer.{$visitor->id}", 300)->get();
    ShopAssistant::fake(['Вітаю']);
    Sleep::fake(syncWithCarbon: true);

    $this->postJson('/chat', ['message' => 'привіт'])->assertConflict()->assertExactJson(['reason' => 'busy']);

    ShopAssistant::assertNeverPrompted();
});

test('an empty or a too long message is refused', function (string $message) {
    $this->postJson('/chat', ['message' => $message])->assertJsonValidationErrorFor('message');
})->with([
    'empty' => [''],
    'too long' => [str_repeat('а', 501)],
]);

test('the chat does not exist while it is off', function () {
    config(['chat.enabled' => false]);

    $this->getJson('/chat')->assertNotFound();
    $this->postJson('/chat', ['message' => 'привіт'])->assertNotFound();
    $this->get('/shop')->assertInertia(fn (Assert $page) => $page->where('chat', null));
});

test('visitors silent for ninety days are deleted with their conversations', function () {
    ShopAssistant::fake(['Стара', 'Нова']);
    chatEvents($this->postJson('/chat', ['message' => 'давно']));
    $this->travel(60)->days();
    chatVisitor();
    chatEvents($this->postJson('/chat', ['message' => 'недавно']));
    $this->travel(31)->days();

    $this->artisan('model:prune', ['--model' => [ChatVisitor::class]])->assertSuccessful();

    expect(ChatVisitor::query()->count())->toBe(1)
        ->and(ConversationMessage::query()->pluck('content')->all())->toBe(['недавно', 'Нова']);
});
