<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Chat 1-to-1 រវាងអ្នកដែលរៀន ឬបង្រៀនវគ្គដូចគ្នា (Real-time តាម Reverb)
 */
class ChatController extends Controller
{
    public function index(Request $request)
    {
        return $this->render($request, null);
    }

    public function show(Request $request, Conversation $conversation)
    {
        abort_unless($conversation->hasParticipant(Auth::user()), 403);

        return $this->render($request, $conversation);
    }

    /**
     * ចាប់ផ្តើម (ឬបើក) ការសន្ទនាជាមួយ user ម្នាក់
     */
    public function with(User $user)
    {
        /** @var User $me */
        $me = Auth::user();
        abort_unless($me->canChatWith($user), 403, __('You can only message people who share a course with you.'));

        return redirect()->route('chat.show', Conversation::between($me, $user));
    }

    public function send(Request $request, Conversation $conversation)
    {
        /** @var User $me */
        $me = Auth::user();
        abort_unless($conversation->hasParticipant($me), 403);

        $data = $request->validate(['body' => 'required|string|max:2000']);

        $message = $conversation->messages()->create([
            'user_id' => $me->id,
            'body' => trim($data['body']),
        ]);
        $conversation->update(['last_message_at' => $message->created_at]);
        $conversation->users()->updateExistingPivot($me->id, ['last_read_at' => $message->created_at]);

        $recipientIds = $conversation->users()->whereKeyNot($me->id)->pluck('users.id')->all();

        // Reverb មិនដំណើរការ ក៏មិនឱ្យការផ្ញើបរាជ័យដែរ — សាររក្សាទុករួចហើយ
        try {
            broadcast(new MessageSent($message, $recipientIds))->toOthers();
        } catch (\Throwable $e) {
            report($e);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => (new MessageSent($message))->message], 201);
        }

        return redirect()->route('chat.show', $conversation);
    }

    /**
     * សម្គាល់ថាបានអាន (ហៅពី JS ពេលទទួលសារថ្មីខណៈកំពុងបើកការសន្ទនា)
     */
    public function markRead(Conversation $conversation)
    {
        abort_unless($conversation->hasParticipant(Auth::user()), 403);
        $conversation->users()->updateExistingPivot(Auth::id(), ['last_read_at' => now()]);

        return response()->noContent();
    }

    private function render(Request $request, ?Conversation $active)
    {
        /** @var User $me */
        $me = Auth::user();

        $conversations = $me->conversations()
            ->with(['users', 'latestMessage'])
            ->orderByDesc('last_message_at')
            ->orderByDesc('conversations.created_at')
            ->get()
            ->each(fn ($c) => $c->unread = $c->unreadCountFor($me));

        $messages = collect();
        if ($active) {
            $active->load('users');
            $messages = $active->messages()->with('user')->latest()->take(100)->get()->reverse()->values();
            $active->users()->updateExistingPivot($me->id, ['last_read_at' => now()]);
            $conversations->firstWhere('id', $active->id)?->setAttribute('unread', 0);
        }

        // អ្នកដែលអាចចាប់ផ្តើម Chat ថ្មីបាន (ស្វែងរកតាមឈ្មោះ)
        $contacts = $me->chatContacts()
            ->where('is_active', true)
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%' . $request->q . '%'))
            ->orderBy('name')
            ->limit(30)
            ->get();

        return view('chat.index', compact('conversations', 'active', 'messages', 'contacts'));
    }
}
