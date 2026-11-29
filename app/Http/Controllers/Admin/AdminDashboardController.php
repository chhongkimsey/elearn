<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_users'      => User::count(),
            'total_students'   => User::where('role', 'student')->count(),
            'total_teachers'   => User::where('role', 'teacher')->count(),
            'total_admins'     => User::where('role', 'admin')->count(),
            'total_courses'    => Course::count(),
            'published'        => Course::where('status', 'published')->count(),
            'drafts'           => Course::where('status', 'draft')->count(),
            'pending'          => Course::where('status', 'pending')->count(),
            'total_enrolls'    => Enrollment::count(),
            'enrolls_week'     => Enrollment::where('created_at', '>=', now()->subDays(7))->count(),
        ];

        $recentUsers = User::latest()->take(6)->get();
        $recentCourses = Course::with('teacher', 'category')->withCount('students')->latest()->take(6)->get();

        // វគ្គដែលគ្រូស្នើសុំឱ្យពិនិត្យ (pending) មកមុន បន្ទាប់មក draft
        $pendingCourses = Course::with('teacher')->withCount('lessons')
            ->where('status', '!=', 'published')
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest()->take(5)->get();

        return view('admin.dashboard', compact('stats', 'recentUsers', 'recentCourses', 'pendingCourses'));
    }

    public function users(Request $request)
    {
        $users = User::query()
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%' . $request->q . '%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->when(in_array($request->role, ['admin', 'teacher', 'student'], true), fn ($q) => $q->where('role', $request->role))
            ->withCount(['courses', 'enrollments'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $roleCounts = User::selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role');

        return view('admin.users.index', compact('users', 'roleCounts'));
    }

    public function updateUserRole(Request $request, User $user)
    {
        $request->validate([
            'role' => 'required|in:admin,teacher,student',
        ]);

        // Admin មិនអាចប្តូរ role ខ្លួនឯងបានទេ (ការពារកុំឱ្យបាត់សិទ្ធិ Admin)
        if ($user->is($request->user())) {
            return back()->with('error', __('You cannot change your own role.'));
        }

        $user->update(['role' => $request->role]);

        return back()->with('success', __('Updated :name\'s role to :role.', ['name' => $user->name, 'role' => __(ucfirst($request->role))]));
    }

    /**
     * បិទ / បើកគណនីអ្នកប្រើ — Admin មិនអាចបិទគណនីខ្លួនឯងបានទេ
     */
    public function toggleUserActive(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('error', __('You cannot deactivate your own account.'));
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', $user->is_active
            ? __(':name can log in again.', ['name' => $user->name])
            : __(':name has been deactivated.', ['name' => $user->name]));
    }

    public function courses(Request $request)
    {
        $courses = Course::with('teacher', 'category')
            ->withCount(['lessons', 'students'])
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%' . $request->q . '%'))
            ->when($request->status === 'published', fn ($q) => $q->where('status', 'published'))
            ->when($request->status === 'pending', fn ($q) => $q->where('status', 'pending'))
            ->when($request->status === 'draft', fn ($q) => $q->where('status', 'draft'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $statusCounts = [
            'all'       => Course::count(),
            'published' => Course::where('status', 'published')->count(),
            'pending'   => Course::where('status', 'pending')->count(),
            'draft'     => Course::where('status', 'draft')->count(),
        ];

        return view('admin.courses.index', compact('courses', 'statusCounts'));
    }

    public function toggleCourseStatus(Course $course)
    {
        $newStatus = $course->status === 'published' ? 'draft' : 'published';
        $course->update(['status' => $newStatus]);

        \App\Support\CourseNotifier::user(
            $course->teacher,
            'course',
            $newStatus === 'published'
                ? __('Your course ":course" is now published.', ['course' => $course->title])
                : __('Your course ":course" was moved back to draft by an admin.', ['course' => $course->title]),
            route('teacher.courses.edit', $course->id),
        );

        return back()->with('success', $newStatus === 'published'
            ? __('":title" is now published.', ['title' => $course->title])
            : __('":title" was moved back to draft.', ['title' => $course->title]));
    }
}
