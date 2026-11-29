<?php

namespace App\Support;

use App\Models\Course;
use App\Models\User;
use App\Notifications\CourseActivityNotification;
use Illuminate\Support\Facades\Notification;

/**
 * ផ្ញើការជូនដំណឹងទៅក្រុមអ្នកប្រើ — មិនឱ្យកំហុសនៃការជូនដំណឹងបញ្ឈប់សកម្មភាពមេ
 */
class CourseNotifier
{
    /** សិស្សដែលបានចុះឈ្មោះក្នុងវគ្គ (មិនរាប់គ្រូម្ចាស់វគ្គ) — តែវគ្គដែលបានផ្សព្វផ្សាយ */
    public static function enrolledStudents(Course $course, string $type, string $message, string $url): void
    {
        if ($course->status !== 'published') {
            return;
        }

        $users = User::whereIn('id', $course->enrollments()->select('user_id'))
            ->whereKeyNot($course->teacher_id)
            ->where('is_active', true)
            ->get();

        self::send($users, $type, $message, $url);
    }

    /** Admin ទាំងអស់ */
    public static function admins(string $type, string $message, string $url): void
    {
        self::send(User::where('role', 'admin')->where('is_active', true)->get(), $type, $message, $url);
    }

    public static function user(?User $user, string $type, string $message, string $url): void
    {
        if ($user) {
            self::send(collect([$user]), $type, $message, $url);
        }
    }

    private static function send($users, string $type, string $message, string $url): void
    {
        if ($users->isEmpty()) {
            return;
        }

        try {
            Notification::send($users, new CourseActivityNotification($type, $message, $url));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
