<?php

namespace App\Support\Chat;

use App\Enums\Locale;
use App\Models\ChatVisitor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * The visitor talking to the assistant, named by the chat cookie. Created
 * with the first message, like the cart with the first product.
 */
class CurrentVisitor
{
    public function __construct(protected Request $request) {}

    public function find(): ?ChatVisitor
    {
        $token = $this->request->cookie((string) config('chat.visitor.cookie'));

        if (! is_string($token) || ! Str::isUuid($token)) {
            return null;
        }

        return ChatVisitor::query()->where('token', $token)->first();
    }

    public function findOrCreate(): ChatVisitor
    {
        $visitor = $this->find() ?? new ChatVisitor(['token' => (string) Str::uuid()]);

        $visitor->locale = Locale::current()->value;
        $visitor->exists ? $visitor->touch() : $visitor->save();

        Cookie::queue(Cookie::make(
            (string) config('chat.visitor.cookie'),
            $visitor->token,
            (int) config('chat.visitor.lifetime_days') * 24 * 60,
            sameSite: 'lax',
        ));

        return $visitor;
    }
}
