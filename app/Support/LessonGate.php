<?php

namespace App\Support;

use App\Models\Course;
use App\Models\LessonCompletion;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * ការចាក់សោមេរៀន៖ មេរៀនដែលមាន Quiz ត្រូវតែជាប់ Quiz សិន ទើបមេរៀនបន្ទាប់ទាំងអស់បើក។
 * មេរៀនដែលគ្មាន Quiz មិនចាក់សោអ្វីទេ (ដូចមុន)។ ម្ចាស់វគ្គ / Admin (Preview) មើលបានទាំងអស់។
 */
class LessonGate
{
    /**
     * Quiz តាមមេរៀនដែលមានសំណួរ (Quiz ទទេមិនរាប់) — [lesson_id => quiz_id]
     */
    public static function quizzedLessons(Course $course): Collection
    {
        return Quiz::where('course_id', $course->id)
            ->whereNotNull('lesson_id')
            ->has('questions')
            ->pluck('id', 'lesson_id');
    }

    /**
     * [lesson_id => true/false] តាមលំដាប់មេរៀន
     */
    public static function unlockedMap(?User $user, Course $course, ?Collection $lessons = null): array
    {
        $lessons ??= $course->sections()->with('lessons')->get()->flatMap->lessons->values();

        if (! $user || $course->isPreviewFor($user)) {
            return $lessons->mapWithKeys(fn ($l) => [$l->id => true])->all();
        }

        $quizzed = self::quizzedLessons($course);
        $done = $quizzed->isEmpty() ? collect() : LessonCompletion::where('user_id', $user->id)
            ->whereIn('lesson_id', $quizzed->keys())->pluck('lesson_id')->flip();

        $map = [];
        $open = true;
        foreach ($lessons as $lesson) {
            $map[$lesson->id] = $open;
            // មេរៀនមាន Quiz ហើយមិនទាន់ជាប់ → មេរៀនបន្ទាប់ទាំងអស់ចាក់សោ
            if ($quizzed->has($lesson->id) && ! $done->has($lesson->id)) {
                $open = false;
            }
        }

        return $map;
    }

    public static function isUnlocked(?User $user, Course $course, int $lessonId): bool
    {
        return self::unlockedMap($user, $course)[$lessonId] ?? false;
    }
}
