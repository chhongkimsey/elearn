<?php

namespace App\Support;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\LessonCompletion;
use App\Models\QuizAttempt;
use App\Models\User;

/**
 * ពិនិត្យលក្ខខណ្ឌទទួលវិញ្ញាបនបត្រ ហើយចេញវិញ្ញាបនបត្រលើកដំបូងដែលសិស្សមានសិទ្ធិ។
 */
class CertificateIssuer
{
    /**
     * មានសិទ្ធិ៖ ចុះឈ្មោះ (មិនមែនម្ចាស់វគ្គ) + រៀនចប់គ្រប់មេរៀន + ជាប់ Quiz មេរៀនទាំងអស់ + ជាប់ Quiz ចុងវគ្គ (បើមាន)
     */
    public static function qualifies(User $user, Course $course): bool
    {
        if ($course->isOwnedBy($user) || ! $course->isEnrolledBy($user)) {
            return false;
        }

        $lessonIds = $course->lessons()->pluck('lessons.id');
        if ($lessonIds->isEmpty()) {
            return false;
        }

        $completed = LessonCompletion::where('user_id', $user->id)->whereIn('lesson_id', $lessonIds)->count();
        if ($completed < $lessonIds->count()) {
            return false;
        }

        // ត្រូវជាប់ Quiz មេរៀនទាំងអស់ — មិនគ្រប់គ្រាន់ពិនិត្យតែ lesson_completions ទេ ព្រោះសិស្សអាចបញ្ចប់មេរៀន
        // មុនពេលគ្រូបន្ថែម Quiz ទៅមេរៀននោះ
        $lessonQuizIds = LessonGate::quizzedLessons($course)->values();
        if ($lessonQuizIds->isNotEmpty()) {
            $passed = QuizAttempt::where('user_id', $user->id)->whereIn('quiz_id', $lessonQuizIds)
                ->where('passed', true)->distinct()->count('quiz_id');
            if ($passed < $lessonQuizIds->count()) {
                return false;
            }
        }

        $quiz = $course->quiz()->withCount('questions')->first();
        if ($quiz && $quiz->questions_count > 0) {
            return QuizAttempt::where('user_id', $user->id)->where('quiz_id', $quiz->id)->where('passed', true)->exists();
        }

        return true;
    }

    /**
     * ចេញវិញ្ញាបនបត្រ (ម្តងគត់) — ត្រឡប់ certificate ដែលមានស្រាប់ ឬថ្មី; null បើមិនទាន់មានសិទ្ធិ
     */
    public static function issueIfQualified(User $user, Course $course): ?Certificate
    {
        $existing = Certificate::where('user_id', $user->id)->where('course_id', $course->id)->first();
        if ($existing) {
            return $existing;
        }

        if (! self::qualifies($user, $course)) {
            return null;
        }

        return Certificate::firstOrCreate(
            ['user_id' => $user->id, 'course_id' => $course->id],
            ['code' => Certificate::codeFor($user->id, $course->id), 'issued_at' => now()]
        );
    }
}
