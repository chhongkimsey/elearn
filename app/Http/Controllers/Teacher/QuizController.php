<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Support\CourseNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class QuizController extends Controller
{
    public function manage(Course $course)
    {
        abort_unless($course->isOwnedBy(Auth::user()), 403);

        $quiz = $course->quiz()->with('questions')->first();

        return view('teacher.quizzes.manage', ['course' => $course, 'quiz' => $quiz, 'lesson' => null]);
    }

    /**
     * Quiz តាមមេរៀន — ប្រើទំព័រដូចគ្នា (សិស្សត្រូវជាប់ ទើបទៅមេរៀនបន្ទាប់)
     */
    public function manageLesson(Lesson $lesson)
    {
        $course = $this->ownedCourseOf($lesson);
        $quiz = $lesson->quiz()->with('questions')->first();

        return view('teacher.quizzes.manage', compact('course', 'quiz', 'lesson'));
    }

    public function storeLesson(Request $request, Lesson $lesson)
    {
        $course = $this->ownedCourseOf($lesson);

        $quiz = Quiz::updateOrCreate(
            ['lesson_id' => $lesson->id],
            $this->validatedSettings($request) + ['course_id' => $course->id]
        );

        return $this->afterSave($quiz, __('Lesson quiz saved.'));
    }

    private function ownedCourseOf(Lesson $lesson): Course
    {
        $course = $lesson->section?->course;
        abort_unless($course && $course->isOwnedBy(Auth::user()), 403);

        return $course;
    }

    /**
     * រក្សាទុកការកំណត់ Quiz៖ ពិន្ទុជាប់ កាលបរិច្ឆេទ ពេលវេលា ចំនួនដង និងការការពារ
     */
    public function storeOrUpdate(Request $request, Course $course)
    {
        abort_unless($course->isOwnedBy(Auth::user()), 403);

        // Quiz ចុងវគ្គ = lesson_id null (មិនប៉ះ Quiz តាមមេរៀន)
        $quiz = Quiz::updateOrCreate(['course_id' => $course->id, 'lesson_id' => null], $this->validatedSettings($request));

        return $this->afterSave($quiz, __('Quiz settings saved successfully!'));
    }

    /**
     * Quiz ថ្មី → រំកិលទៅផ្នែក "បន្ថែមសំណួរ" (ជំហានទី ២) ភ្លាម
     */
    private function afterSave(Quiz $quiz, string $message)
    {
        $url = url()->previous();

        return redirect()->to($quiz->wasRecentlyCreated ? strtok($url, '#') . '#add-question' : $url)->with('success', $message);
    }

    private function validatedSettings(Request $request): array
    {
        $validated = $request->validate([
            'title'              => 'required|string|max:255',
            'passing_score'      => 'required|integer|min:1|max:100',
            'available_from'     => 'nullable|date',
            'available_until'    => 'nullable|date|after:available_from',
            'time_limit_minutes' => 'nullable|integer|min:1|max:600',
            'max_attempts'       => 'nullable|integer|min:1|max:50',
            'show_answers'       => ['required', Rule::in(Quiz::SHOW_ANSWERS)],
        ]);

        $validated['shuffle_questions'] = $request->boolean('shuffle_questions');
        $validated['shuffle_options'] = $request->boolean('shuffle_options');

        return $validated;
    }

    public function storeQuestion(Request $request, Quiz $quiz)
    {
        abort_unless($quiz->course->isOwnedBy(Auth::user()), 403);

        $validated = $request->validate([
            'question'       => 'required|string',
            'option_a'       => 'required|string|max:255',
            'option_b'       => 'required|string|max:255',
            'option_c'       => 'required|string|max:255',
            'option_d'       => 'required|string|max:255',
            'correct_option' => 'required|in:a,b,c,d',
            'explanation'    => 'nullable|string|max:2000',
        ]);

        $isFirstQuestion = ! $quiz->questions()->exists();
        $quiz->questions()->create($validated);

        // សំណួរទីមួយ = តេស្តអាចធ្វើបាន → ជូនដំណឹងសិស្សដែលបានចុះឈ្មោះ
        if ($isFirstQuestion) {
            CourseNotifier::enrolledStudents(
                $quiz->course,
                'quiz',
                __('New quiz available in ":course": :quiz', ['course' => $quiz->course->title, 'quiz' => $quiz->title]),
                $quiz->studentRoute('show'),
            );
        }

        return back()->with('success', __('Question added!'));
    }

    public function destroyQuestion(QuizQuestion $question)
    {
        abort_unless($question->quiz->course->isOwnedBy(Auth::user()), 403);

        $question->delete();

        return back()->with('success', __('Question deleted!'));
    }
}
