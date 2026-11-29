<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CourseController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $courses = $user->courses()
            ->with('category')
            ->withCount(['lessons', 'students'])
            ->withAvg('reviews', 'rating')
            ->latest()
            ->paginate(12);

        // ស្ថិតិសង្ខេបសម្រាប់គ្រូ
        $stats = [
            'courses'   => $user->courses()->count(),
            'published' => $user->courses()->where('status', 'published')->count(),
            'students'  => \App\Models\Enrollment::whereIn('course_id', $user->courses()->select('id'))->distinct('user_id')->count('user_id'),
            'learning'  => $user->enrollments()->whereNotIn('course_id', $user->courses()->select('id'))->count(),
        ];

        return view('teacher.courses.index', compact('courses', 'stats'));
    }

    public function create()
    {
        $categories = Category::all();
        return view('teacher.courses.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'description' => 'nullable|string',
            'outcomes'    => 'nullable|string|max:2000',
            'level'       => 'nullable|in:beginner,intermediate,advanced',
            'thumbnail'   => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        if ($request->hasFile('thumbnail')) {
            $validated['thumbnail'] = $request->file('thumbnail')->store('thumbnails', 'public');
        }

        $validated['level'] = $validated['level'] ?? 'beginner';
        $validated['outcomes'] = Course::parseOutcomes($validated['outcomes'] ?? null);
        $validated['teacher_id'] = auth()->id();
        $validated['slug'] = Str::slug($validated['title']) . '-' . Str::random(5);
        $validated['status'] = 'draft';

        $course = Course::create($validated);

        return redirect()->route('teacher.courses.edit', $course->id)->with('success', __('Course created! Now add sections and lessons.'));
    }

    public function edit(Course $course)
    {
        if ($course->teacher_id !== auth()->id()) {
            abort(403);
        }

        // Load ទាំង Sections, Lessons និង Attachments
        $course->load(['sections.lessons.attachments', 'sections.lessons.quiz' => fn ($q) => $q->withCount('questions')]);
        $categories = Category::all();

        return view('teacher.courses.edit', compact('course', 'categories'));
    }

    /**
     * កែប្រែព័ត៌មានវគ្គ (តែម្ចាស់វគ្គ)
     */
    public function update(Request $request, Course $course)
    {
        abort_unless($course->isOwnedBy(auth()->user()), 403);

        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'description' => 'nullable|string',
            'outcomes'    => 'nullable|string|max:2000',
            'level'       => 'nullable|in:beginner,intermediate,advanced',
            'thumbnail'   => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        // ប្តូររូបភាព ហើយលុបរូបចាស់
        if ($request->hasFile('thumbnail')) {
            if ($course->thumbnail) {
                Storage::disk('public')->delete($course->thumbnail);
            }
            $validated['thumbnail'] = $request->file('thumbnail')->store('thumbnails', 'public');
        } else {
            unset($validated['thumbnail']);
        }

        $validated['level'] = $validated['level'] ?? $course->level;
        $validated['outcomes'] = Course::parseOutcomes($validated['outcomes'] ?? null);

        // បង្កើត slug ថ្មី តែពេលចំណងជើងប្តូរ
        if ($validated['title'] !== $course->title) {
            $validated['slug'] = Str::slug($validated['title']) . '-' . Str::random(5);
        }

        $course->update($validated);

        return redirect()->route('teacher.courses.edit', $course->id)
            ->with('success', __('Course updated successfully.'));
    }

    /**
     * លុបវគ្គ រួមទាំងរូបភាព ឯកសារមេរៀន និងឯកសារភ្ជាប់ (តែម្ចាស់វគ្គ)
     */
    public function destroy(Course $course)
    {
        abort_unless($course->isOwnedBy(auth()->user()), 403);

        $course->load('sections.lessons.attachments');

        // ឯកសារមេរៀន និងឯកសារភ្ជាប់ (ទាំង disk ឯកជន និង public ចាស់)
        foreach ($course->sections as $section) {
            foreach ($section->lessons as $lesson) {
                LessonController::deleteFiles($lesson);
            }
        }

        if ($course->thumbnail) {
            Storage::disk('public')->delete($course->thumbnail);
        }

        // sections / lessons / enrollments ត្រូវលុបតាម FK cascade
        $course->delete();

        return redirect()->route('teacher.courses.index')
            ->with('success', __('Course deleted.'));
    }

    /**
     * គ្រូស្នើសុំឱ្យ Admin ពិនិត្យ និងផ្សព្វផ្សាយ (draft → pending)
     */
    public function submitForReview(Course $course)
    {
        abort_unless($course->isOwnedBy(auth()->user()), 403);

        if ($course->lessons()->count() === 0) {
            return back()->with('error', __('Add at least one lesson before submitting for review.'));
        }

        if ($course->status === 'draft') {
            $course->update(['status' => 'pending']);

            \App\Support\CourseNotifier::admins(
                'review',
                __(':teacher submitted ":course" for review.', ['teacher' => auth()->user()->name, 'course' => $course->title]),
                route('admin.courses.index', ['status' => 'pending']),
            );
        }

        return back()->with('success', __('Submitted for review. An admin will publish your course soon.'));
    }

    /**
     * គ្រូដកវគ្គចេញពីសាធារណៈ ឬបោះបង់ការស្នើសុំ (published/pending → draft)
     */
    public function unpublish(Course $course)
    {
        abort_unless($course->isOwnedBy(auth()->user()), 403);

        $course->update(['status' => 'draft']);

        return back()->with('success', __('Course moved back to draft.'));
    }
}
