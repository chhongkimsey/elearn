<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Support\CertificateIssuer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;

class CertificateController extends Controller
{
    /**
     * វិញ្ញាបនបត្ររបស់ខ្ញុំ — វិញ្ញាបនបត្រដែលទទួលបាន + វគ្គដែលកំពុងរៀនឆ្ពោះទៅ
     */
    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $courses = $user->enrolledCourses()
            ->where('courses.teacher_id', '!=', $user->id)
            ->where('courses.status', 'published')
            ->with(['teacher', 'category', 'quiz'])
            ->withCount('lessons')
            ->get();

        // ចេញវិញ្ញាបនបត្រសម្រាប់វគ្គដែលបានបញ្ចប់ ប៉ុន្តែមិនទាន់មាន row (ឧ. បញ្ចប់មុនមានតារាង certificates)
        foreach ($courses as $course) {
            CertificateIssuer::issueIfQualified($user, $course);
        }

        $certificates = \App\Models\Certificate::with(['course.teacher', 'course.category'])
            ->where('user_id', $user->id)
            ->latest('issued_at')
            ->get();

        // វគ្គដែលមិនទាន់ទទួលវិញ្ញាបនបត្រ៖ % មេរៀន និងស្ថានភាពតេស្ត
        $certifiedIds = $certificates->pluck('course_id')->all();
        $completedByCourse = \App\Models\LessonCompletion::where('user_id', $user->id)
            ->join('lessons', 'lessons.id', '=', 'lesson_completions.lesson_id')
            ->join('sections', 'sections.id', '=', 'lessons.section_id')
            ->selectRaw('sections.course_id, count(*) as total')
            ->groupBy('sections.course_id')
            ->pluck('total', 'course_id');

        $inProgress = $courses->reject(fn ($c) => in_array($c->id, $certifiedIds))->map(function ($course) use ($user, $completedByCourse) {
            $done = (int) ($completedByCourse[$course->id] ?? 0);
            $course->progress = $course->lessons_count ? (int) min(100, round($done / $course->lessons_count * 100)) : 0;
            $course->needs_quiz = $course->quiz && ! \App\Models\QuizAttempt::where('user_id', $user->id)
                ->where('quiz_id', $course->quiz->id)->where('passed', true)->exists();

            return $course;
        })->sortByDesc('progress')->values();

        return view('certificates.index', compact('certificates', 'inProgress'));
    }

    public function download(Course $course)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // ១. តែសិស្សដែលបានចុះឈ្មោះ (ម្ចាស់វគ្គមិនទទួលវិញ្ញាបនបត្រវគ្គខ្លួនឯងទេ)
        abort_if(! $course->isEnrolledBy($user) || $course->isOwnedBy($user), 403, __('You are not enrolled in this course.'));

        // ២. ចេញវិញ្ញាបនបត្រ (ម្តងគត់) បើបំពេញលក្ខខណ្ឌ
        $certificate = CertificateIssuer::issueIfQualified($user, $course);

        if (! $certificate) {
            $quiz = $course->quiz()->withCount('questions')->first();

            return $quiz && $quiz->questions_count > 0
                ? redirect()->route('student.quiz.show', $course->slug)
                    ->with('error', __('Complete all lessons and pass the Final Quiz (minimum :score%) to unlock your certificate.', ['score' => $quiz->passing_score]))
                : back()->with('error', __('Please complete 100% of the lessons before downloading your certificate.'));
        }

        $course->load('teacher');

        // ៣. ប្រើលេខកូដ និងថ្ងៃចេញដែលរក្សាទុក — មិនប្តូររាល់ពេលទាញយកទេ
        $pdf = Pdf::loadView('certificates.template', [
            'student_name'   => $user->name,
            'course_title'   => $course->title,
            'completed_date' => $certificate->issued_at->format('F d, Y'),
            'certificate_id' => $certificate->code,
            'teacher_name'   => $course->teacher->name ?? 'Instructor',
        ])->setPaper('a4', 'landscape');

        return $pdf->download("Certificate-{$course->slug}.pdf");
    }
}
