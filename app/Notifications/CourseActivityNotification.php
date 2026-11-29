<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

/**
 * ការជូនដំណឹងទូទៅក្នុងវគ្គ (មេរៀនថ្មី តេស្តថ្មី វគ្គត្រូវបានផ្សព្វផ្សាយ សិស្សចុះឈ្មោះ...)
 * type ប្រើសម្រាប់ជ្រើស icon ក្នុង dropdown: lesson | quiz | course | enroll | review
 */
class CourseActivityNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $type,
        public string $message,
        public string $url,
    ) {}

    // ប្រភេទនីមួយៗ ត្រូវនឹងចំណូលចិត្តមួយក្នុង Settings → Notifications
    public const PREFERENCE_FOR = [
        'lesson'      => 'notify_course_updates',
        'quiz'        => 'notify_course_updates',
        'course'      => 'notify_course_updates',
        'enroll'      => 'notify_teaching',
        'review'      => 'notify_teaching',
        'quiz_result' => 'notify_teaching',
    ];

    public function via(object $notifiable): array
    {
        // អ្នកប្រើបិទប្រភេទនេះ → មិនផ្ញើ
        $pref = self::PREFERENCE_FOR[$this->type] ?? null;
        if ($pref && method_exists($notifiable, 'preference') && ! $notifiable->preference($pref)) {
            return [];
        }

        return ['database', 'broadcast'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'    => $this->type,
            'message' => $this->message,
            'url'     => $this->url,
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
