<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ChatVisitorFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Laravel\Ai\Models\Conversation;
use Laravel\Ai\Models\ConversationMessage;

/**
 * Whoever talks to the shop assistant, known only by a cookie. Deleted
 * together with the conversation after a time of silence.
 *
 * @property int $id
 * @property string $token
 * @property string $locale
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class ChatVisitor extends Model
{
    /** @use HasFactory<ChatVisitorFactory> */
    use HasFactory, Prunable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'token',
        'locale',
    ];

    protected static function booted(): void
    {
        static::deleting(function (ChatVisitor $visitor): void {
            $visitor->forgetConversations();
        });
    }

    /**
     * @return MorphMany<Conversation, $this>
     */
    public function conversations(): MorphMany
    {
        return $this->morphMany(Conversation::class, 'participant');
    }

    public function forgetConversations(): void
    {
        ConversationMessage::query()->whereIn('conversation_id', $this->conversations()->select('id'))->delete();
        $this->conversations()->delete();
    }

    /**
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->where('updated_at', '<', now()->subDays((int) config('chat.visitor.lifetime_days')));
    }
}
