<?php

namespace App\Notifications;

use App\Models\LessonComment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

/**
 * ជូនដំណឹងពេលមាន comment ថ្មីក្នុងមេរៀន។
 * ដំណើរការតាម queue — ត្រូវ run `php artisan queue:work` ទើបផ្ញើចេញ។
 */
class NewLessonCommentNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public LessonComment $comment)
    {
        $this->comment->loadMissing(['user', 'lesson.section.course']);
    }

    public function via(object $notifiable): array
    {
        // អ្នកប្រើបិទការជូនដំណឹង comment ក្នុង Settings
        if (method_exists($notifiable, 'preference') && ! $notifiable->preference('notify_comments')) {
            return [];
        }

        return ['database', 'broadcast'];
    }

    public function toArray(object $notifiable): array
    {
        $course = $this->comment->lesson->section->course;
        $sender = $this->comment->user->name;
        $lesson = $this->comment->lesson->title;

        // ម្ចាស់វគ្គទទួលសារជា "គ្រូ"; គ្រូផ្សេងដែលចុះឈ្មោះរៀន ទទួលដូចសិស្សធម្មតា
        $isOwner = $course->isOwnedBy($notifiable);

        return [
            'type'         => 'comment',
            'comment_id'   => $this->comment->id,
            'sender_name'  => $sender,
            'lesson_title' => $lesson,
            'as_teacher'   => $isOwner,
            'message'      => $isOwner
                ? __(':name asked a question in your course ":course" — :lesson', ['name' => $sender, 'course' => $course->title, 'lesson' => $lesson])
                : __(':name commented on ":lesson"', ['name' => $sender, 'lesson' => $lesson]),
            'url'          => route('student.learn', ['course' => $course->slug, 'lesson' => $this->comment->lesson_id]) . '#comments-section',
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
