<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\QuizAttempt;
use App\Support\LessonGate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LearningController extends Controller
{
    public function learn(Request $request, Course $course)
    {
        $userId = Auth::id();

        abort_if(!$course->canBeAccessedBy(Auth::user()), 403, __('You must enroll in this course first.'));

        $course->load(['sections.lessons.attachments', 'sections.lessons.quiz' => fn ($q) => $q->withCount('questions'), 'quiz.questions']);

        // ម្ចាស់វគ្គ / Admin មើលជា Preview — វឌ្ឍនភាពមិនត្រូវបានរក្សាទុក
        $isPreview = $course->isPreviewFor(Auth::user());

        $allLessons = $course->sections->flatMap->lessons->values();
        // បើ ?lesson=ID មិនមែនជារបស់វគ្គនេះ → ត្រឡប់ទៅមេរៀនទីមួយ (null បើវគ្គគ្មានមេរៀន)
        $currentLesson = ($request->filled('lesson')
            ? $allLessons->firstWhere('id', (int) $request->lesson)
            : null) ?? $allLessons->first();

        // ការចាក់សោ៖ មេរៀនក្រោយ Quiz មេរៀនដែលមិនទាន់ជាប់ មិនអាចបើកបានទេ
        $unlocked = LessonGate::unlockedMap(Auth::user(), $course, $allLessons);
        if ($currentLesson && ! ($unlocked[$currentLesson->id] ?? true)) {
            $lastOpen = $allLessons->filter(fn ($l) => $unlocked[$l->id] ?? false)->last();

            return redirect()->route('student.learn', ['course' => $course->slug, 'lesson' => $lastOpen?->id])
                ->with('error', __('Pass the lesson quiz to unlock the next lessons.'));
        }

        // ផ្ទុក comment សម្រាប់មេរៀនបច្ចុប្បន្នតែប៉ុណ្ណោះ
        $currentLesson?->load('comments.user');

        $completedLessonIds = LessonCompletion::where('user_id', $userId)
            ->whereIn('lesson_id', $allLessons->pluck('id'))
            ->pluck('lesson_id')
            ->toArray();

        // ១. គណនា Progress % (រាប់បញ្ចូលទាំង Lessons និង Final Quiz ប្រសិនបើមាន)
        $hasQuiz = $course->quiz && $course->quiz->questions->count() > 0;
        $hasPassedQuiz = false;

        if ($hasQuiz) {
            $hasPassedQuiz = QuizAttempt::where('user_id', $userId)
                ->where('quiz_id', $course->quiz->id)
                ->where('passed', true)
                ->exists();
        }

        $totalSteps = $allLessons->count() + ($hasQuiz ? 1 : 0);
        $completedSteps = count($completedLessonIds) + ($hasPassedQuiz ? 1 : 0);
        $progress = $totalSteps > 0 ? (int) round(($completedSteps / $totalSteps) * 100) : 0;

        // ២. លក្ខខណ្ឌអនុញ្ញាតឱ្យចុចប៊ូតុង Get Certificate
        $allLessonsDone = $allLessons->count() > 0 && count($completedLessonIds) >= $allLessons->count();
        // ប្រើលក្ខខណ្ឌតែមួយជាមួយការចេញវិញ្ញាបនបត្រ (រួមទាំងការជាប់ Quiz មេរៀន)
        $canDownloadCertificate = ! $isPreview && $allLessonsDone && \App\Support\CertificateIssuer::qualifies(Auth::user(), $course);

        return view('student.learn', compact(
            'course',
            'currentLesson',
            'completedLessonIds',
            'progress',
            'hasQuiz',
            'hasPassedQuiz',
            'canDownloadCertificate',
            'isPreview',
            'unlocked'
        ));
    }

    public function markComplete(Lesson $lesson)
    {
        $userId = Auth::id();

        // មេរៀនត្រូវតែស្ថិតក្នុងវគ្គមួយ ហើយ user ត្រូវមានសិទ្ធិចូលរៀនវគ្គនោះ
        $course = $lesson->section?->course;
        abort_unless($course && $course->canBeAccessedBy(Auth::user()), 403);

        // Preview mode មិនរក្សាទុកវឌ្ឍនភាពទេ
        if ($course->isPreviewFor(Auth::user())) {
            return back()->with('error', __('Preview mode — progress is not saved.'));
        }

        // មេរៀនមាន Quiz៖ បញ្ចប់បានតែដោយជាប់ Quiz (មិនអាចចុច Mark/Unmark ដោយដៃ)
        if ($lesson->quiz()->has('questions')->exists()) {
            return back()->with('error', __('Pass the lesson quiz to complete this lesson.'));
        }

        // មេរៀនដែលនៅចាក់សោ មិនអាចបញ្ចប់បានទេ
        abort_unless(LessonGate::isUnlocked(Auth::user(), $course, $lesson->id), 403, __('Pass the lesson quiz to unlock the next lessons.'));

        $existing = LessonCompletion::where('user_id', $userId)
            ->where('lesson_id', $lesson->id)
            ->first();

        if ($existing) {
            $existing->delete(); // ចុចម្តងទៀតដើម្បី Unmark (ប្រសិនបើចង់)
        } else {
            LessonCompletion::create([
                'user_id' => $userId,
                'lesson_id' => $lesson->id,
            ]);

            // ចេញវិញ្ញាបនបត្រភ្លាម បើនេះជាជំហានចុងក្រោយ
            \App\Support\CertificateIssuer::issueIfQualified(Auth::user(), $course);
        }

        return back();
    }
}