<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\LessonCompletion;
use Illuminate\Support\Facades\Auth;

/**
 * My Learning៖ វគ្គដែលបានចុះឈ្មោះ + "បន្តមើល" (Continue watching)
 */
class DashboardController extends Controller
{
    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // វគ្គដែលបានចុះឈ្មោះ — មិនរាប់វគ្គដែលខ្លួនឯងជាគ្រូបង្រៀន
        // លាក់វគ្គដែលមិនទាន់/លែងផ្សព្វផ្សាយ (ព្រាង ឬរង់ចាំពិនិត្យ) ទោះបានចុះឈ្មោះពីមុនក៏ដោយ
        $courses = $user->enrolledCourses()
            ->where('courses.teacher_id', '!=', $user->id)
            ->where('courses.status', 'published')
            ->with(['teacher', 'category', 'sections.lessons'])
            ->get();

        $allLessonIds = $courses->flatMap(fn ($c) => $c->sections->flatMap->lessons->pluck('id'));
        $completions = LessonCompletion::where('user_id', $user->id)
            ->whereIn('lesson_id', $allLessonIds)
            ->get(['lesson_id', 'created_at'])
            ->keyBy('lesson_id');

        $courses = $courses->map(function ($course) use ($completions) {
            $lessons = $course->sections->flatMap->lessons->values();
            $done = $lessons->filter(fn ($l) => $completions->has($l->id));
            $remaining = $lessons->reject(fn ($l) => $completions->has($l->id));

            $course->lessons_total = $lessons->count();
            $course->lessons_done = $done->count();
            $course->progress = $lessons->count() ? (int) min(100, round($done->count() / $lessons->count() * 100)) : 0;
            // រយៈពេលនៅសល់ (វិនាទី) — មេរៀនដែលមិនទាន់បញ្ចប់
            $course->seconds_left = (int) $remaining->sum('duration');
            $course->lessons_left = $remaining->count();
            // មេរៀនបន្ទាប់ = មេរៀនដំបូងដែលមិនទាន់បញ្ចប់
            $course->next_lesson_id = $remaining->first()?->id;
            // សកម្មភាពចុងក្រោយ = ពេលបញ្ចប់មេរៀនចុងក្រោយ (ឬថ្ងៃចុះឈ្មោះ)
            $course->last_activity = $done->map(fn ($l) => $completions[$l->id]->created_at)->max() ?? $course->pivot?->created_at;

            return $course;
        });

        // កំពុងរៀន (0% < វឌ្ឍនភាព < 100%) តម្រៀបតាមសកម្មភាពចុងក្រោយ
        $continueWatching = $courses
            ->filter(fn ($c) => $c->progress > 0 && $c->progress < 100)
            ->sortByDesc(fn ($c) => $c->last_activity?->timestamp ?? 0)
            ->values();

        // កំពុងរៀនមុន → មិនទាន់ចាប់ផ្តើម → បានបញ្ចប់
        $enrolledCourses = $courses->sortBy(fn ($c) => match (true) {
            $c->progress > 0 && $c->progress < 100 => 0,
            $c->progress === 0 => 1,
            default => 2,
        })->values();

        // មិនទាន់មានវគ្គកំពុងរៀន → ណែនាំវគ្គដែលមិនទាន់ចាប់ផ្តើម (ចុះឈ្មោះចុងក្រោយមុន)
        $upNext = $continueWatching->isEmpty()
            ? $courses->filter(fn ($c) => $c->progress === 0 && $c->lessons_total > 0)
                ->sortByDesc(fn ($c) => $c->pivot?->created_at?->timestamp ?? 0)->take(2)->values()
            : collect();

        $categories = $courses->pluck('category')->filter()->unique('id')->sortBy('name')->values();

        $stats = [
            'enrolled'     => $courses->count(),
            'in_progress'  => $courses->filter(fn ($c) => $c->progress > 0 && $c->progress < 100)->count(),
            'completed'    => $courses->filter(fn ($c) => $c->progress >= 100)->count(),
            'certificates' => \App\Models\Certificate::where('user_id', $user->id)->count(),
        ];

        return view('student.dashboard', compact('enrolledCourses', 'continueWatching', 'upNext', 'categories', 'stats'));
    }
}
