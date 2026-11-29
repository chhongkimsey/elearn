<?php

namespace App\Http\Controllers;

use App\Events\CommentDeleted;
use App\Events\NewCommentEvent;
use App\Models\Lesson;
use App\Models\LessonComment;
use App\Models\User;
use App\Notifications\NewLessonCommentNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;

class LessonCommentController extends Controller
{
    public function store(Request $request, Lesson $lesson)
    {
        $lesson->load('section.course');
        $course = $lesson->section?->course;

        // ត្រូវតែមានសិទ្ធិចូលរៀនវគ្គ ទើប comment បាន
        abort_unless($course && $course->canBeAccessedBy(Auth::user()), 403);

        $request->validate([
            'body' => 'required|string|max:1000',
        ]);

        $comment = LessonComment::create([
            'lesson_id' => $lesson->id,
            'user_id' => Auth::id(),
            'comment' => $request->input('body'),
        ]);

        $comment->load('user');

        // បាញ់ Real-Time Event — បើ Reverb មិនដំណើរការ ក៏មិនឱ្យការ post បរាជ័យដែរ
        try {
            broadcast(new NewCommentEvent($comment))->toOthers();
        } catch (\Throwable $e) {
            report($e);
        }

        // ផ្ញើ Notification ទៅគ្រូម្ចាស់ Course និងអ្នកធ្លាប់ Comment
        $participantIds = LessonComment::where('lesson_id', $lesson->id)
            ->pluck('user_id')
            ->push($course->teacher_id)
            ->unique()
            ->reject(fn ($id) => (int) $id === (int) Auth::id());

        $recipients = User::whereIn('id', $participantIds)->get();

        if ($recipients->isNotEmpty()) {
            try {
                Notification::send($recipients, new NewLessonCommentNotification($comment));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        // AJAX (មិន reload ទំព័រ)៖ ផ្ញើកាត comment ដែល render រួច (Blade escape អត្ថបទ user រួចហើយ)
        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('Comment posted!'),
                'html' => view('student.partials.comment', ['comment' => $comment, 'course' => $course])->render(),
            ], 201);
        }

        return back()->with('success', __('Comment posted!'));
    }

    public function destroy(Request $request, LessonComment $comment)
    {
        abort_if($comment->user_id !== Auth::id() && Auth::user()->role !== 'admin', 403);

        $lessonId = $comment->lesson_id;
        $commentId = $comment->id;
        $comment->delete();

        // ប្រាប់អ្នកផ្សេងឱ្យដក comment ចេញពីទំព័រ
        try {
            broadcast(new CommentDeleted($lessonId, $commentId))->toOthers();
        } catch (\Throwable $e) {
            report($e);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => __('Comment deleted.'), 'id' => $commentId]);
        }

        return back()->with('success', __('Comment deleted.'));
    }

    public function markAllRead()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $user->unreadNotifications->markAsRead();

        return back();
    }
}
