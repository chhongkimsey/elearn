<?php

namespace App\Events;

use App\Models\Message;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * សារ Chat ថ្មី — ផ្ញើទៅ channel ឯកជននៃការសន្ទនា និងទៅ channel របស់អ្នកទទួល (សម្រាប់ badge)
 */
class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public array $message;

    /** @param int[] $recipientIds */
    public function __construct(Message $message, public array $recipientIds = [])
    {
        $message->loadMissing('user');

        $this->message = [
            'id'              => $message->id,
            'conversation_id' => $message->conversation_id,
            'user_id'         => $message->user_id,
            'user_name'       => $message->user->name,
            'body'            => $message->body,
            'time'            => $message->created_at->format('H:i'),
        ];
    }

    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel('conversation.' . $this->message['conversation_id'])];

        foreach ($this->recipientIds as $id) {
            $channels[] = new PrivateChannel('App.Models.User.' . $id);
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'message.sent';
    }

    public function broadcastWith(): array
    {
        return ['message' => $this->message];
    }
}
