<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\LessonComment;
use App\Models\LessonCompletion;
use App\Models\QuizAttempt;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * ផ្ទាំងតាមដានវឌ្ឍនភាពសិស្សសម្រាប់គ្រូ (វគ្គមួយ)៖ % មេរៀន ពិន្ទុតេស្ត សកម្មភាពចុងក្រោយ
 */
class StudentProgressController extends Controller
{
    public function index(Request $request, Course $course)
    {
        abort_unless($course->isOwnedBy($request->user()), 403);

        $rows = $this->rows($course);

        // ស្វែងរក និងតម្រៀប
        if ($request->filled('q')) {
            $term = mb_strtolower($request->q);
            $rows = $rows->filter(fn ($r) => str_contains(mb_strtolower($r['name'] . ' ' . $r['email']), $term));
        }
        $sort = in_array($request->sort, ['name', 'progress', 'score', 'activity'], true) ? $request->sort : 'activity';
        $rows = match ($sort) {
            'name'     => $rows->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE),
            'progress' => $rows->sortByDesc('progress'),
            'score'    => $rows->sortByDesc(fn ($r) => $r['best_score'] ?? -1),
            default    => $rows->sortByDesc(fn ($r) => $r['last_activity']?->timestamp ?? 0),
        };

        $all = $this->rows($course);
        $attempted = $all->whereNotNull('best_score');
        $summary = [
            'students'     => $all->count(),
            'avg_progress' => $all->count() ? (int) round($all->avg('progress')) : 0,
            'completed'    => $all->where('certified', true)->count(),
            'pass_rate'    => $attempted->count() ? (int) round($attempted->where('passed', true)->count() / $attempted->count() * 100) : null,
            'avg_score'    => $attempted->count() ? (int) round($attempted->avg('best_score')) : null,
            'active_week'  => $all->filter(fn ($r) => $r['last_activity']?->gt(now()->subDays(7)))->count(),
        ];

        return view('teacher.courses.students', [
            'course' => $course,
            'rows' => $rows->values(),
            'summary' => $summary,
            'hasQuiz' => (bool) $course->quiz,
            'sort' => $sort,
        ]);
    }

    /**
     * ទាញយកជា CSV (បើកបានក្នុង Excel — មាន BOM សម្រាប់អក្សរខ្មែរ)
     */
    public function export(Request $request, Course $course): StreamedResponse
    {
        abort_unless($course->isOwnedBy($request->user()), 403);

        $rows = $this->rows($course)->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE);
        $filename = str($course->title)->slug() . '-students-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Name', 'Email', 'Enrolled', 'Lessons completed', 'Total lessons', 'Progress %', 'Best quiz score %', 'Quiz attempts', 'Passed', 'Tab switches', 'Certificate', 'Last activity']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['name'], $r['email'], $r['enrolled_at']?->format('Y-m-d'),
                    $r['completed'], $r['total_lessons'], $r['progress'],
                    $r['best_score'] ?? '', $r['attempts'], $r['passed'] ? 'yes' : 'no',
                    $r['tab_switches'], $r['certified'] ? 'yes' : 'no',
                    $r['last_activity']?->format('Y-m-d H:i'),
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * គណនាទិន្នន័យសិស្សម្នាក់ៗ (ប្រើ query រួម ដើម្បីកុំឱ្យយឺត)
     */
    private function rows(Course $course): Collection
    {
        $enrollments = Enrollment::with('user')
            ->where('course_id', $course->id)
            ->where('user_id', '!=', $course->teacher_id)
            ->get()
            ->filter(fn ($e) => $e->user);

        $userIds = $enrollments->pluck('user_id');
        $lessonIds = $course->lessons()->pluck('lessons.id');
        $totalLessons = $lessonIds->count();
        $quiz = $course->quiz;

        $completed = LessonCompletion::whereIn('user_id', $userIds)->whereIn('lesson_id', $lessonIds)
            ->selectRaw('user_id, count(*) as total, max(created_at) as last_at')->groupBy('user_id')->get()->keyBy('user_id');

        $attempts = $quiz ? QuizAttempt::where('quiz_id', $quiz->id)->whereIn('user_id', $userIds)->submitted()
            ->selectRaw('user_id, count(*) as total, max(score) as best, max(case when passed then 1 else 0 end) as passed, sum(tab_switches) as switches, max(submitted_at) as last_at')
            ->groupBy('user_id')->get()->keyBy('user_id') : collect();

        $comments = LessonComment::whereIn('lesson_id', $lessonIds)->whereIn('user_id', $userIds)
            ->selectRaw('user_id, max(created_at) as last_at')->groupBy('user_id')->pluck('last_at', 'user_id');

        $certified = Certificate::where('course_id', $course->id)->whereIn('user_id', $userIds)->pluck('user_id')->flip();

        return $enrollments->map(function ($e) use ($completed, $attempts, $comments, $certified, $totalLessons) {
            $done = (int) ($completed[$e->user_id]->total ?? 0);
            $attempt = $attempts[$e->user_id] ?? null;

            $last = collect([$e->created_at, $completed[$e->user_id]->last_at ?? null, $attempt?->last_at, $comments[$e->user_id] ?? null])
                ->filter()->map(fn ($d) => \Illuminate\Support\Carbon::parse($d))->max();

            return [
                'user'          => $e->user,
                'name'          => $e->user->name,
                'email'         => $e->user->email,
                'enrolled_at'   => $e->enrolled_at ?? $e->created_at,
                'completed'     => $done,
                'total_lessons' => $totalLessons,
                'progress'      => $totalLessons ? (int) min(100, round($done / $totalLessons * 100)) : 0,
                'best_score'    => $attempt ? (int) $attempt->best : null,
                'attempts'      => (int) ($attempt->total ?? 0),
                'passed'        => (bool) ($attempt->passed ?? false),
                'tab_switches'  => (int) ($attempt->switches ?? 0),
                'certified'     => isset($certified[$e->user_id]),
                'last_activity' => $last,
            ];
        })->values();
    }
}
