<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PublicCourseController extends Controller
{
    /**
     * ទំព័រដើម (សាធារណៈ) — Hero + បញ្ជីវគ្គ + About
     */
    public function index(Request $request)
    {
        $courses = $this->catalog($request, 9);

        // ស្ថិតិសម្រាប់ផ្នែក About
        $stats = [
            'courses' => Course::published()->count(),
            'students' => Enrollment::distinct('user_id')->count('user_id'),
            'teachers' => Course::published()->distinct('teacher_id')->count('teacher_id'),
        ];

        return view('welcome', [
            'courses' => $courses,
            // តែប្រភេទដែលមានវគ្គបានផ្សព្វផ្សាយ (កុំបង្ហាញប៊ូតុងដែលចុចហើយទទេ)
            'categories' => Category::whereHas('courses', fn ($q) => $q->where('status', 'published'))->orderBy('name')->get(),
            'enrolledIds' => $this->enrolledIds(),
            'stats' => $stats,
        ]);
    }

    /**
     * Browse Courses ក្រោយ login — បញ្ជីវគ្គដដែល ប៉ុន្តែនៅក្នុងទម្រង់ Sidebar
     * ភ្ញៀវ (មិន login) → ទៅទំព័រដើមសាធារណៈ
     */
    public function browse(Request $request)
    {
        if (! Auth::check()) {
            return redirect()->to(route('home', $request->only('search', 'category')) . '#courses');
        }

        return view('courses.browse', [
            'courses' => $this->catalog($request, 12),
            // តែប្រភេទដែលមានវគ្គបានផ្សព្វផ្សាយ
            'categories' => Category::whereHas('courses', fn ($q) => $q->where('status', 'published'))->orderBy('name')->get(),
            'enrolledIds' => $this->enrolledIds(),
        ]);
    }

    /**
     * វគ្គដែលបានផ្សព្វផ្សាយ ច្រោះតាម category និងពាក្យស្វែងរក
     */
    private function catalog(Request $request, int $perPage)
    {
        return Course::published()
            ->with(['category', 'teacher'])
            ->withCount(['lessons', 'students'])
            ->withSum('lessons', 'duration') // រយៈពេលសរុប (វិនាទី)
            ->withAvg('reviews', 'rating')
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->category))
            ->when($request->filled('search'), fn ($q) => $q->where('title', 'like', '%' . $request->search . '%'))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * វគ្គដែល user បានចុះឈ្មោះរួច — ដើម្បីបង្ហាញ "Continue" ជំនួស "Enroll Now"
     */
    private function enrolledIds(): array
    {
        return Auth::check()
            ? Enrollment::where('user_id', Auth::id())->pluck('course_id')->all()
            : [];
    }

    /**
     * Course Details Page
     */
    public function show(Course $course)
    {
        // វគ្គ draft៖ 404 លើកលែងតែម្ចាស់វគ្គ ឬ Admin
        abort_unless($course->isVisibleTo(Auth::user()), 404);

        $course->load(['teacher', 'category', 'sections.lessons.attachments', 'reviews.user', 'quiz.questions']);
        $course->loadCount(['lessons', 'students']);

        $isEnrolled = false;
        if (Auth::check()) {
            $isEnrolled = Enrollment::where('user_id', Auth::id())
                ->where('course_id', $course->id)
                ->exists();
        }

        // អាចចុចចូលមេរៀនពីតារាងមាតិកាបាន (បានចុះឈ្មោះ / ម្ចាស់វគ្គ / Admin)
        $canAccess = $course->canBeAccessedBy(Auth::user());

        return view('courses.show', compact('course', 'isEnrolled', 'canAccess'));
    }

    /**
     * Student clicks "Enroll Now"
     */
    public function enroll(Course $course)
    {
        $userId = Auth::id();

        // គ្រូមិនចាំបាច់ចុះឈ្មោះរៀនវគ្គខ្លួនឯងទេ — បើកមើលជា Preview បានតែម្តង
        if ($course->isOwnedBy(Auth::user())) {
            return redirect()->route('student.learn', $course->slug)
                ->with('success', __('This is your own course — opened in preview mode.'));
        }

        // មិនអនុញ្ញាតឱ្យចុះឈ្មោះវគ្គ draft
        abort_if($course->status !== 'published', 404);

        $alreadyEnrolled = Enrollment::where('user_id', $userId)
            ->where('course_id', $course->id)
            ->exists();

        if (!$alreadyEnrolled) {
            Enrollment::create([
                'user_id' => $userId,
                'course_id' => $course->id,
            ]);

            \App\Support\CourseNotifier::user(
                $course->teacher,
                'enroll',
                __(':name enrolled in ":course".', ['name' => Auth::user()->name, 'course' => $course->title]),
                route('teacher.courses.students', $course),
            );
        }

        return redirect()->route('student.learn', $course->slug)
            ->with('success', __('Enrolled successfully! Happy learning.'));
    }
}