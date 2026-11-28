<?php

namespace Modules\Tasks\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatThread extends Model
{
    protected $table = 'tasks_chat_threads';

    protected $fillable = ['scope', 'scope_id', 'title', 'created_by', 'last_message_at'];

    protected $casts = [
        'last_message_at' => 'datetime',
    ];

    public function participants(): HasMany
    {
        return $this->hasMany(ChatThreadParticipant::class, 'thread_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'thread_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isParticipant(int $userId): bool
    {
        return $this->participants()->where('user_id', $userId)->exists();
    }

    public function isDirect(): bool
    {
        return $this->scope === 'dm';
    }

    /** Stable key for a 1:1 DM between two users (order-independent). */
    public static function directTitleKey(int $userA, int $userB): string
    {
        $a = min($userA, $userB);
        $b = max($userA, $userB);

        return "dm:{$a}:{$b}";
    }

    /**
     * Find or create a private 1:1 thread between two users.
     */
    public static function findOrCreateDirect(int $userA, int $userB): self
    {
        if ($userA === $userB) {
            throw new \InvalidArgumentException('Cannot create a direct message thread with yourself.');
        }

        $title = self::directTitleKey($userA, $userB);
        $thread = self::query()->where('scope', 'dm')->where('title', $title)->first();

        if (! $thread) {
            $thread = self::create([
                'scope'           => 'dm',
                'scope_id'          => 0,
                'title'             => $title,
                'created_by'        => $userA,
                'last_message_at'   => null,
            ]);
        }

        foreach ([$userA, $userB] as $uid) {
            ChatThreadParticipant::firstOrCreate(
                ['thread_id' => $thread->id, 'user_id' => $uid],
                ['role' => 'member']
            );
        }

        return $thread->fresh(['participants.user']);
    }

    /** Human-readable title for the chat header (DM shows the other person). */
    public function displayTitleFor(int $viewerId): string
    {
        if ($this->title && ! $this->isDirect()) {
            return $this->title;
        }

        if ($this->isDirect()) {
            $other = $this->participants()
                ->with('user:id,name')
                ->where('user_id', '!=', $viewerId)
                ->first();

            return $other?->user?->name
                ? 'Private · ' . $other->user->name
                : 'Private message';
        }

        return $this->title ?: ('Thread #' . $this->id);
    }
}
