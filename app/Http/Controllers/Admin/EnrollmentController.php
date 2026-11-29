<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Http\Request;

class EnrollmentController extends Controller
{
    public function index(Request $request)
    {
        $enrollments = Enrollment::with(['user', 'course.teacher'])
            ->when($request->filled('course'), fn ($q) => $q->where('course_id', $request->integer('course')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . $request->q . '%';
                $q->whereHas('user', fn ($u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $courses = Course::orderBy('title')->get(['id', 'title']);

        return view('admin.enrollments.index', compact('enrollments', 'courses'));
    }

    /**
     * ដកសិស្សចេញពីវគ្គ (មិនលុបវឌ្ឍនភាព ឬលទ្ធផល quiz ទេ)
     */
    public function destroy(Enrollment $enrollment)
    {
        $enrollment->load('user', 'course');
        $enrollment->delete();

        return back()->with('success', __(':name was removed from ":course".', [
            'name' => $enrollment->user->name ?? '—',
            'course' => $enrollment->course->title ?? '—',
        ]));
    }
}
