<?php

namespace App\Http\Controllers\Storefront;

use App\Ai\Agents\ShopAssistant;
use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\SendChatMessageRequest;
use App\Support\Cart\CurrentCart;
use App\Support\Chat\ChatBudget;
use App\Support\Chat\ChatStream;
use App\Support\Chat\ChatTurn;
use App\Support\Chat\CurrentVisitor;
use App\Support\Chat\ProductMarkers;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Laravel\Ai\Models\ConversationMessage;
use Symfony\Component\HttpFoundation\Response as BaseResponse;

/**
 * The chat with the shop assistant. A visitor has one conversation, found
 * by a cookie; the address of a conversation is never taken from the client.
 */
class ChatController extends Controller
{
    protected const int SHOWN_MESSAGES = 50;

    /**
     * Seconds to wait for the visitor's previous answer to end (they may
     * have closed it halfway), and how long a lost lock lives.
     */
    protected const int WAIT_SECONDS = 15;

    protected const int LOCK_SECONDS = 300;

    /**
     * The conversation so far, when the panel opens.
     */
    public function show(CurrentVisitor $currentVisitor): JsonResponse
    {
        $conversation = $currentVisitor->find()?->conversations()->latest('updated_at')->first();

        $messages = $conversation === null ? collect() : $conversation->messages()
            ->latest('id')
            ->limit(self::SHOWN_MESSAGES)
            ->get()
            ->reverse()
            ->filter(fn (ConversationMessage $message): bool => trim((string) $message->content) !== '')
            ->values();

        return response()->json([
            'messages' => $messages->map(fn (ConversationMessage $message): array => [
                'id' => $message->id,
                'role' => $message->role,
                'text' => $message->content,
            ]),
            'products' => ProductMarkers::cards(ProductMarkers::idsIn($messages->pluck('content')->implode("\n")), Locale::current()),
        ]);
    }

    public function store(
        SendChatMessageRequest $request,
        CurrentVisitor $currentVisitor,
        CurrentCart $currentCart,
        ChatBudget $budget,
        ChatStream $stream,
    ): BaseResponse {
        if ($budget->isSpent()) {
            return response()->json(['reason' => 'resting'], 503);
        }

        $visitor = $currentVisitor->findOrCreate();
        $lock = Cache::lock("chat.answer.{$visitor->id}", self::LOCK_SECONDS);

        try {
            $lock->block(self::WAIT_SECONDS);
        } catch (LockTimeoutException) {
            return response()->json(['reason' => 'busy'], 409);
        }

        $assistant = new ShopAssistant(new ChatTurn(Locale::current(), $currentCart->find(), $request->viewedProduct()));
        $assistant->continueLastConversation($visitor);

        return $stream->response($assistant, $request->message(), function () use ($lock): void {
            $lock->release();
        });
    }

    /**
     * "Start over": the conversation is deleted for good.
     */
    public function destroy(CurrentVisitor $currentVisitor): Response
    {
        $currentVisitor->find()?->forgetConversations();

        return response()->noContent();
    }
}
