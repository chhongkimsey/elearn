<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    protected $fillable = ['last_message_at'];

    protected $casts = [
        'last_message_at' => 'datetime',
    ];

    public function users()
    {
        return $this->belongsToMany(User::class)->withPivot('last_read_at')->withTimestamps();
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function latestMessage()
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    public function hasParticipant(?User $user): bool
    {
        return $user !== null && $this->users()->whereKey($user->id)->exists();
    }

    /**
     * អ្នកម្ខាងទៀតក្នុងការសន្ទនា 1-to-1
     */
    public function otherParticipant(User $me): ?User
    {
        return $this->users->first(fn ($u) => $u->id !== $me->id);
    }

    /**
     * រកការសន្ទនារវាងពីរនាក់ ឬបង្កើតថ្មី
     */
    public static function between(User $a, User $b): self
    {
        $existing = self::whereHas('users', fn ($q) => $q->whereKey($a->id))
            ->whereHas('users', fn ($q) => $q->whereKey($b->id))
            ->has('users', '=', 2)
            ->first();

        if ($existing) {
            return $existing;
        }

        $conversation = self::create();
        $conversation->users()->attach([$a->id, $b->id]);

        return $conversation;
    }

    /**
     * ចំនួនសារមិនទាន់អានសម្រាប់ user
     */
    public function unreadCountFor(User $user): int
    {
        $lastRead = $this->users->firstWhere('id', $user->id)?->pivot?->last_read_at;

        return $this->messages()
            ->where('user_id', '!=', $user->id)
            ->when($lastRead, fn ($q) => $q->where('created_at', '>', $lastRead))
            ->count();
    }
}
