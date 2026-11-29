<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseReview;
use App\Models\Enrollment;
use Illuminate\Http\Request;

class CourseReviewController extends Controller
{
    public function store(Request $request, Course $course)
    {
        $user = auth()->user();

        // ត្រួតពិនិត្យ៖ មានតែសិស្សដែលបាន Enroll រៀនរួចទេ ទើបអាច Review បាន
        $isEnrolled = Enrollment::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->exists();

        // ម្ចាស់វគ្គមិនអាច review វគ្គខ្លួនឯងបានទេ
        if ($course->isOwnedBy($user)) {
            return back()->with('error', __('You cannot review your own course.'));
        }

        if (!$isEnrolled) {
            return back()->with('error', __('You must enroll in this course before leaving a review.'));
        }

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        CourseReview::updateOrCreate(
            [
                'user_id' => $user->id,
                'course_id' => $course->id,
            ],
            [
                'rating' => $validated['rating'],
                'comment' => $validated['comment'],
            ]
        );

        return back()->with('success', __('Thank you for your feedback!'));
    }
}