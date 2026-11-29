<?php

namespace App\Events;

use App\Models\LessonComment;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NewCommentEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $commentData;

    public function __construct(LessonComment $comment)
    {
        $this->commentData = [
            'id'         => $comment->id,
            'lesson_id'  => $comment->lesson_id,
            'user_name'  => $comment->user->name,
            'user_role'  => $comment->user->role,
            // Badge "Instructor" តែគ្រូម្ចាស់វគ្គប៉ុណ្ណោះ
            'is_instructor' => $comment->lesson->section->course->isOwnedBy($comment->user),
            'comment'    => $comment->comment,
            'created_at' => $comment->created_at->diffForHumans(),
        ];
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('lesson.' . $this->commentData['lesson_id']),
        ];
    }

    public function broadcastAs(): string
    {
        return 'comment.posted';
    }
}