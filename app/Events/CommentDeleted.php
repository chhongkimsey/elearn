<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CommentDeleted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $lessonId;
    public int $commentId;

    public function __construct(int $lessonId, int $commentId)
    {
        $this->lessonId = $lessonId;
        $this->commentId = $commentId;
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('lesson.' . $this->lessonId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'comment.deleted';
    }

    public function broadcastWith(): array
    {
        return [
            'comment_id' => $this->commentId,
        ];
    }
}