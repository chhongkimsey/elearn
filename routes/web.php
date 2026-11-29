<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Teacher\CourseController;
use App\Http\Controllers\Teacher\LessonController;
use App\Http\Controllers\Teacher\SectionController;
use App\Http\Controllers\Teacher\StudentProgressController;
use App\Http\Controllers\PublicCourseController;
use App\Http\Controllers\Student\LearningController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\EnrollmentController as AdminEnrollmentController;
use App\Http\Controllers\LessonCommentController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LessonAttachmentController;
use App\Http\Controllers\LessonFileController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\Student\CertificateController;
use App\Http\Controllers\Student\DashboardController;
use App\Http\Controllers\CourseReviewController;
use App\Http\Controllers\Teacher\QuizController as TeacherQuizController;
use App\Http\Controllers\Student\QuizController as StudentQuizController;
use App\Http\Controllers\CertificateVerificationController;
use Illuminate\Support\Facades\Session;

// ប្តូរភាសា (សាធារណៈ)
Route::get('/lang/{locale}', function (string $locale) {
    if (in_array($locale, ['en', 'km'])) {
        Session::put('locale', $locale);
    }
    return back();
})->name('lang.switch');

// ផ្ទៀងផ្ទាត់វិញ្ញាបនបត្រ (សាធារណៈ)
Route::get('/verify-certificate', [CertificateVerificationController::class, 'index'])->name('certificate.verify');

// ទំព័រព័ត៌មាន (សាធារណៈ)
Route::get('/help', [PageController::class, 'help'])->name('pages.help');
Route::get('/privacy', [PageController::class, 'privacy'])->name('pages.privacy');
Route::get('/terms', [PageController::class, 'terms'])->name('pages.terms');

// ================= 1. PUBLIC ROUTES (ភ្ញៀវមើលឃើញធម្មតា) =================
Route::get('/', [PublicCourseController::class, 'index'])->name('home');
// Browse Courses៖ login → ទម្រង់ Sidebar; ភ្ញៀវ → ទំព័រដើម
Route::get('/courses', [PublicCourseController::class, 'browse'])->name('courses.index');
Route::get('/courses/{course:slug}', [PublicCourseController::class, 'show'])->name('courses.show');

// ================= 2. AUTHENTICATED ROUTES =================
Route::middleware(['auth'])->group(function () {

    // Role Redirector
    Route::get('/dashboard', function (Request $request) {
        /** @var User $user */
        $user = $request->user();

        return match ($user->role) {
            'admin'   => redirect()->route('admin.dashboard'),
            'teacher' => redirect()->route('teacher.dashboard'),
            'student' => redirect()->route('student.dashboard'),
            default   => redirect()->route('home'),
        };
    })->name('dashboard');

    // Course Reviews & Enroll
    Route::post('/courses/{course}/reviews', [CourseReviewController::class, 'store'])->name('courses.reviews.store');
    Route::post('/courses/{course}/enroll', [PublicCourseController::class, 'enroll'])->name('courses.enroll');

    // Certificate Routes (ដាក់ទាំងឈ្មោះថ្មី និងឈ្មោះចាស់ ដើម្បីកុំឱ្យ Error គ្រប់ទំព័រ)
    // វិញ្ញាបនបត្ររបស់ខ្ញុំ (ទម្រង់ Sidebar)
    Route::get('/certificates', [CertificateController::class, 'index'])->name('certificates.index');
    Route::get('/courses/{course:slug}/certificate-download', [CertificateController::class, 'download'])->name('student.certificate.download');
    Route::get('/courses/{course}/certificate', [CertificateController::class, 'download'])->name('student.courses.certificate');

    // Student Quiz Routes (Intro -> Take -> Submit -> Result)
    Route::get('/learn/{course:slug}/quiz', [StudentQuizController::class, 'show'])->name('student.quiz.show');
    Route::get('/learn/{course:slug}/quiz/start', [StudentQuizController::class, 'take'])->name('student.quiz.take');
    Route::post('/learn/{course:slug}/quiz', [StudentQuizController::class, 'submit'])->name('student.quiz.submit');
    Route::get('/learn/{course:slug}/quiz/result/{attempt}', [StudentQuizController::class, 'result'])->name('student.quiz.result');

    // Quiz តាមមេរៀន (ត្រូវជាប់ ទើបបានទៅមេរៀនបន្ទាប់)
    Route::get('/learn/{course:slug}/lessons/{lesson}/quiz', [StudentQuizController::class, 'lessonShow'])->name('student.lesson-quiz.show');
    Route::get('/learn/{course:slug}/lessons/{lesson}/quiz/start', [StudentQuizController::class, 'lessonTake'])->name('student.lesson-quiz.take');
    Route::post('/learn/{course:slug}/lessons/{lesson}/quiz', [StudentQuizController::class, 'lessonSubmit'])->name('student.lesson-quiz.submit');
    Route::get('/learn/{course:slug}/lessons/{lesson}/quiz/result/{attempt}', [StudentQuizController::class, 'lessonResult'])->name('student.lesson-quiz.result');

    // Real-Time Comments & Notifications
    Route::post('/lessons/{lesson}/comments', [LessonCommentController::class, 'store'])->name('lessons.comments.store');
    Route::delete('/comments/{comment}', [LessonCommentController::class, 'destroy'])->name('lessons.comments.destroy');
    Route::post('/notifications/read-all', [LessonCommentController::class, 'markAllRead'])->name('notifications.readAll');

    // Chat 1-to-1 (Real-time)
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::get('/chat/with/{user}', [ChatController::class, 'with'])->name('chat.with');
    Route::get('/chat/{conversation}', [ChatController::class, 'show'])->name('chat.show');
    Route::post('/chat/{conversation}/messages', [ChatController::class, 'send'])
        ->middleware('throttle:60,1') // អតិបរមា ៦០ សារ/នាទី
        ->name('chat.send');
    Route::post('/chat/{conversation}/read', [ChatController::class, 'markRead'])->name('chat.read');

    // ឯកសារមេរៀនឯកជន (វីដេអូ / PDF / ស្លាយ) — controller ពិនិត្យសិទ្ធិចូលរៀន
    Route::get('/lessons/{lesson}/file', [LessonFileController::class, 'show'])->name('lessons.file');

    // ទាញយកឯកសារភ្ជាប់ (controller ពិនិត្យសិទ្ធិចូលរៀន)
    Route::get('/attachments/{attachment}/download', [LessonAttachmentController::class, 'download'])->name('lessons.attachments.download');

    // ================= CLASSROOM / LEARN (Student, Teacher, Admin អាចចូលបាន) =================
    Route::middleware('role:student,teacher,admin')->prefix('student')->name('student.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/learn/{course:slug}', [LearningController::class, 'learn'])->name('learn');
        Route::post('/lessons/{lesson}/complete', [LearningController::class, 'markComplete'])->name('lessons.complete');
    });

    // ================= TEACHER ONLY =================
    Route::middleware('role:teacher')->prefix('teacher')->name('teacher.')->group(function () {
        Route::get('/dashboard', [CourseController::class, 'index'])->name('dashboard');
        Route::resource('courses', CourseController::class)->except('show');

        // Sections & Lessons Management
        Route::post('/courses/{course}/sections', [SectionController::class, 'store'])->name('sections.store');
        Route::put('/sections/{section}', [SectionController::class, 'update'])->name('sections.update');
        Route::delete('/sections/{section}', [SectionController::class, 'destroy'])->name('sections.destroy');
        Route::post('/sections/{section}/move', [SectionController::class, 'move'])->name('sections.move');

        Route::post('/sections/{section}/lessons', [LessonController::class, 'store'])->name('lessons.store');
        Route::put('/lessons/{lesson}', [LessonController::class, 'update'])->name('lessons.update');
        Route::delete('/lessons/{lesson}', [LessonController::class, 'destroy'])->name('lessons.destroy');
        Route::post('/lessons/{lesson}/move', [LessonController::class, 'move'])->name('lessons.move');

        // វឌ្ឍនភាពសិស្ស និង CSV
        Route::get('/courses/{course}/students', [StudentProgressController::class, 'index'])->name('courses.students');
        Route::get('/courses/{course}/students/export', [StudentProgressController::class, 'export'])->name('courses.students.export');

        // ស្ថានភាពវគ្គ៖ ស្នើសុំពិនិត្យ / ឈប់ផ្សព្វផ្សាយ
        Route::post('/courses/{course}/submit-review', [CourseController::class, 'submitForReview'])->name('courses.submitReview');
        Route::post('/courses/{course}/unpublish', [CourseController::class, 'unpublish'])->name('courses.unpublish');
    });

    // ================= TEACHER ONLY (រក្សា URL និងឈ្មោះ route ដើម — គ្មាន prefix) =================
    Route::middleware('role:teacher')->group(function () {
        // Quiz
        Route::get('/courses/{course}/quiz', [TeacherQuizController::class, 'manage'])->name('teacher.quiz.manage');
        Route::post('/courses/{course}/quiz', [TeacherQuizController::class, 'storeOrUpdate'])->name('teacher.quiz.store');
        Route::get('/lessons/{lesson}/quiz', [TeacherQuizController::class, 'manageLesson'])->name('teacher.lesson-quiz.manage');
        Route::post('/lessons/{lesson}/quiz', [TeacherQuizController::class, 'storeLesson'])->name('teacher.lesson-quiz.store');
        Route::post('/quizzes/{quiz}/questions', [TeacherQuizController::class, 'storeQuestion'])->name('teacher.quiz.questions.store');
        Route::delete('/quiz-questions/{question}', [TeacherQuizController::class, 'destroyQuestion'])->name('teacher.quiz.questions.destroy');

        // ឯកសារភ្ជាប់ (upload / លុប)
        Route::post('/lessons/{lesson}/attachments', [LessonAttachmentController::class, 'store'])->name('lessons.attachments.store');
        Route::delete('/attachments/{attachment}', [LessonAttachmentController::class, 'destroy'])->name('lessons.attachments.destroy');
    });

    // ================= ADMIN ONLY =================
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // User Management
        Route::get('/users', [AdminDashboardController::class, 'users'])->name('users.index');
        Route::patch('/users/{user}/role', [AdminDashboardController::class, 'updateUserRole'])->name('users.updateRole');
        Route::patch('/users/{user}/active', [AdminDashboardController::class, 'toggleUserActive'])->name('users.toggleActive');

        // Categories
        Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

        // Enrollments
        Route::get('/enrollments', [AdminEnrollmentController::class, 'index'])->name('enrollments.index');
        Route::delete('/enrollments/{enrollment}', [AdminEnrollmentController::class, 'destroy'])->name('enrollments.destroy');

        // Course Management
        Route::get('/courses', [AdminDashboardController::class, 'courses'])->name('courses.index');
        Route::patch('/courses/{course}/status', [AdminDashboardController::class, 'toggleCourseStatus'])->name('courses.toggleStatus');
    });

    // ================= SETTINGS (tabbed) =================
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
    Route::patch('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile');
    Route::patch('/settings/preferences', [SettingsController::class, 'updatePreferences'])->name('settings.preferences');

    // ================= PROFILE MANAGEMENT =================
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';