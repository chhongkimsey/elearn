<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizAttemptAnswer;
use App\Support\CertificateIssuer;
use App\Support\CourseNotifier;
use App\Support\LessonGate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * ការធ្វើតេស្តរបស់សិស្ស៖ Intro → Take (បង្កើត attempt "កំពុងធ្វើ") → Submit → Result
 *
 * ការធ្វើតេស្តត្រូវបានរក្សាទុកពេលចាប់ផ្តើម (started_at) ដូច្នេះ refresh ទំព័រ
 * មិនអាចកំណត់ម៉ោងឡើងវិញ ឬបង្កើនចំនួនដងសាកបានទេ។
 */
class QuizController extends Controller
{
    private function checkEnrollment(Course $course): int
    {
        abort_if(!$course->canBeAccessedBy(Auth::user()), 403, __('You must enroll in this course first.'));

        return Auth::id();
    }

    // ---------- Quiz ចុងវគ្គ ----------
    public function show(Course $course)
    {
        return $this->showQuiz($course, $course->quiz()->withCount('questions')->firstOrFail());
    }

    public function take(Course $course)
    {
        return $this->takeQuiz($course, $course->quiz()->with('questions')->firstOrFail());
    }

    public function submit(Request $request, Course $course)
    {
        return $this->submitQuiz($request, $course, $course->quiz()->with('questions')->firstOrFail());
    }

    public function result(Course $course, QuizAttempt $attempt)
    {
        return $this->resultQuiz($course, $course->quiz()->with('questions')->firstOrFail(), $attempt);
    }

    // ---------- Quiz តាមមេរៀន ----------
    public function lessonShow(Course $course, Lesson $lesson)
    {
        return $this->showQuiz($course, $this->lessonQuiz($course, $lesson)->loadCount('questions'));
    }

    public function lessonTake(Course $course, Lesson $lesson)
    {
        return $this->takeQuiz($course, $this->lessonQuiz($course, $lesson)->load('questions'));
    }

    public function lessonSubmit(Request $request, Course $course, Lesson $lesson)
    {
        return $this->submitQuiz($request, $course, $this->lessonQuiz($course, $lesson)->load('questions'));
    }

    public function lessonResult(Course $course, Lesson $lesson, QuizAttempt $attempt)
    {
        return $this->resultQuiz($course, $this->lessonQuiz($course, $lesson)->load('questions'), $attempt);
    }

    /**
     * Quiz របស់មេរៀន — មេរៀនត្រូវនៅក្នុងវគ្គនេះ ហើយត្រូវបានដោះសោរួច (ជាប់ Quiz មេរៀនមុនៗ)
     */
    private function lessonQuiz(Course $course, Lesson $lesson): Quiz
    {
        abort_unless($lesson->section?->course_id === $course->id, 404);
        $this->checkEnrollment($course);

        $quiz = $lesson->quiz;
        abort_if(! $quiz, 404);

        abort_unless(LessonGate::isUnlocked(Auth::user(), $course, $lesson->id), 403, __('Pass the previous lesson quiz first.'));

        $quiz->setRelation('course', $course)->setRelation('lesson', $lesson);

        return $quiz;
    }

    // ដំណាក់កាលទី ១៖ ទំព័រណែនាំមុនចាប់ផ្ដើម
    private function showQuiz(Course $course, Quiz $quiz)
    {
        $userId = $this->checkEnrollment($course);
        $quiz->setRelation('course', $course);
        $isPreview = $course->isPreviewFor(Auth::user());

        $attempts = $isPreview ? collect() : QuizAttempt::where('user_id', $userId)
            ->where('quiz_id', $quiz->id)->submitted()->latest('submitted_at')->get();

        $inProgress = $isPreview ? null : $this->inProgressAttempt($quiz, $userId);
        $attemptsUsed = $attempts->count() + ($inProgress ? 1 : 0);
        $attemptsLeft = $quiz->max_attempts ? max(0, $quiz->max_attempts - $attemptsUsed) : null;

        return view('student.quizzes.intro', [
            'course' => $course,
            'quiz' => $quiz,
            'attempts' => $attempts,
            'bestAttempt' => $attempts->sortByDesc('score')->first(),
            'lastAttempt' => $attempts->first(),
            'inProgress' => $inProgress,
            'attemptsLeft' => $attemptsLeft,
            'isPreview' => $isPreview,
        ]);
    }

    // ដំណាក់កាលទី ២៖ ចាប់ផ្តើម ឬបន្តការធ្វើតេស្ត
    private function takeQuiz(Course $course, Quiz $quiz)
    {
        $userId = $this->checkEnrollment($course);
        $quiz->setRelation('course', $course);
        $isPreview = $course->isPreviewFor(Auth::user());

        if ($quiz->questions->isEmpty()) {
            return $this->backToIntro($quiz, __('This quiz has no questions yet.'));
        }

        // Preview៖ មិនរក្សាទុក attempt ទេ — បង្ហាញម៉ោងរាប់ថយក្រោយតែប៉ុណ្ណោះ
        if ($isPreview) {
            $attempt = new QuizAttempt(['quiz_id' => $quiz->id, 'started_at' => now()]);
            $attempt->setRelation('quiz', $quiz);

            return view('student.quizzes.take', $this->takeData($course, $quiz, $attempt, $userId, true));
        }

        $attempt = $this->inProgressAttempt($quiz, $userId);

        // បើផុតម៉ោងហើយ (ឧ. បិទ browser) → បញ្ជូនដោយគ្មានចម្លើយ
        if ($attempt && $attempt->isOverdue()) {
            $this->finalize($quiz, $attempt, [], 0);
            $attempt = null;
        }

        if (! $attempt) {
            if ($quiz->notOpenYet()) {
                return $this->backToIntro($quiz, __('This quiz opens on :date.', ['date' => $quiz->available_from->translatedFormat('d M Y, H:i')]));
            }
            if ($quiz->isClosed()) {
                return $this->backToIntro($quiz, __('This quiz is closed.'));
            }

            $used = QuizAttempt::where('user_id', $userId)->where('quiz_id', $quiz->id)->count();
            if ($quiz->max_attempts && $used >= $quiz->max_attempts) {
                return $this->backToIntro($quiz, __('You have used all :count attempts for this quiz.', ['count' => $quiz->max_attempts]));
            }

            $attempt = QuizAttempt::create([
                'user_id' => $userId, 'quiz_id' => $quiz->id,
                'score' => 0, 'passed' => false, 'started_at' => now(),
            ]);
        }

        $attempt->setRelation('quiz', $quiz);

        return view('student.quizzes.take', $this->takeData($course, $quiz, $attempt, $attempt->id, false));
    }

    // គណនាពិន្ទុ រក្សាទុកចម្លើយ និងបញ្ជូនទៅទំព័រលទ្ធផល
    private function submitQuiz(Request $request, Course $course, Quiz $quiz)
    {
        $userId = $this->checkEnrollment($course);
        $quiz->setRelation('course', $course);

        if ($quiz->questions->isEmpty()) {
            return $this->backToIntro($quiz, __('This quiz has no questions yet.'));
        }

        $answers = (array) $request->input('answers', []);
        $tabSwitches = min(999, max(0, (int) $request->input('tab_switches', 0)));

        // Preview mode៖ បង្ហាញលទ្ធផលភ្លាម តែមិនរក្សាទុក
        if ($course->isPreviewFor(Auth::user())) {
            [$score, $passed, $rows] = $this->grade($quiz, $answers);
            $attempt = new QuizAttempt(['user_id' => $userId, 'quiz_id' => $quiz->id, 'score' => $score, 'passed' => $passed, 'tab_switches' => $tabSwitches]);
            $attempt->created_at = $attempt->submitted_at = now();
            $answerModels = collect($rows)->map(fn ($row) => new QuizAttemptAnswer($row));

            return view('student.quizzes.result', $this->resultData($course, $quiz, $attempt, $answerModels, true, true));
        }

        $attempt = $this->inProgressAttempt($quiz, $userId);
        if (! $attempt) {
            return $this->backToIntro($quiz, __('Start the quiz first.'));
        }

        // បញ្ជូនយឺតពេក (ក្រោយម៉ោង + ពេលបន្ថែម) → មិនទទួលចម្លើយ
        $attempt->setRelation('quiz', $quiz);
        if ($attempt->isOverdue()) {
            $answers = [];
            session()->flash('error', __('Time was up — answers submitted after the time limit were not counted.'));
        }

        $this->finalize($quiz, $attempt, $answers, $tabSwitches);

        // ជូនដំណឹងគ្រូពេលសិស្សបញ្ជូនតេស្ត
        CourseNotifier::user(
            $course->teacher,
            'quiz_result',
            __(':name scored :score% on ":quiz"', ['name' => Auth::user()->name, 'score' => $attempt->score, 'quiz' => $quiz->title]),
            route('teacher.courses.students', $course),
        );

        if ($attempt->passed) {
            // Quiz មេរៀន៖ ជាប់ = មេរៀនបានបញ្ចប់ (ដោះសោមេរៀនបន្ទាប់)
            if ($quiz->lesson_id) {
                LessonCompletion::firstOrCreate(['user_id' => $userId, 'lesson_id' => $quiz->lesson_id]);
            }
            CertificateIssuer::issueIfQualified(Auth::user(), $course);
        }

        return redirect()->to($quiz->studentRoute('result', [$attempt->id]));
    }

    // ដំណាក់កាលទី ៣៖ ទំព័រលទ្ធផល និងពិនិត្យចម្លើយ
    private function resultQuiz(Course $course, Quiz $quiz, QuizAttempt $attempt)
    {
        $userId = $this->checkEnrollment($course);
        abort_if($attempt->user_id !== $userId || $attempt->submitted_at === null, 403);

        $quiz->setRelation('course', $course);
        abort_if($attempt->quiz_id !== $quiz->id, 404);

        $hasPassed = QuizAttempt::where('user_id', $userId)->where('quiz_id', $quiz->id)->where('passed', true)->exists();

        return view('student.quizzes.result', $this->resultData($course, $quiz, $attempt->load('answers'), $attempt->answers, false, $hasPassed));
    }

    private function inProgressAttempt(Quiz $quiz, int $userId): ?QuizAttempt
    {
        return QuizAttempt::where('user_id', $userId)->where('quiz_id', $quiz->id)->inProgress()->latest()->first();
    }

    /**
     * ដាក់ពិន្ទុ ហើយបិទការធ្វើតេស្ត (រក្សាទុកចម្លើយ)
     */
    private function finalize(Quiz $quiz, QuizAttempt $attempt, array $answers, int $tabSwitches): void
    {
        [$score, $passed, $rows] = $this->grade($quiz, $answers);

        DB::transaction(function () use ($attempt, $score, $passed, $rows, $tabSwitches) {
            $attempt->update([
                'score' => $score,
                'passed' => $passed,
                'submitted_at' => now(),
                'tab_switches' => $tabSwitches,
            ]);
            $attempt->answers()->createMany($rows);
        });
    }

    /**
     * ដាក់ពិន្ទុ៖ ត្រឡប់ [ពិន្ទុ %, ជាប់/ធ្លាក់, ជួរចម្លើយ]
     */
    private function grade(Quiz $quiz, array $submitted): array
    {
        $correct = 0;
        $rows = [];

        foreach ($quiz->questions as $q) {
            $selected = $submitted[$q->id] ?? null;
            $isCorrect = $selected !== null && $selected === $q->correct_option;
            $correct += $isCorrect ? 1 : 0;

            $rows[] = [
                'quiz_question_id' => $q->id,
                'selected_option'  => in_array($selected, ['a', 'b', 'c', 'd'], true) ? $selected : null,
                'is_correct'       => $isCorrect,
            ];
        }

        $score = (int) round($correct / $quiz->questions->count() * 100);

        return [$score, $score >= $quiz->passing_score, $rows];
    }

    private function takeData(Course $course, Quiz $quiz, QuizAttempt $attempt, int $seed, bool $isPreview): array
    {
        $deadline = $attempt->deadline();

        return [
            'course' => $course,
            'quiz' => $quiz,
            'attempt' => $attempt,
            'questions' => $quiz->orderedQuestions($seed),
            'seed' => $seed,
            // Carbon 3 ត្រឡប់ float — បំប្លែងជាវិនាទីគត់
            'secondsLeft' => $deadline ? max(0, (int) floor(now()->diffInSeconds($deadline, false))) : null,
            'isPreview' => $isPreview,
        ];
    }

    private function resultData(Course $course, Quiz $quiz, QuizAttempt $attempt, $answers, bool $isPreview, bool $hasPassed): array
    {
        return [
            'course' => $course,
            'quiz' => $quiz,
            'attempt' => $attempt,
            'answersByQuestion' => $answers->keyBy('quiz_question_id'),
            'correctCount' => $answers->where('is_correct', true)->count(),
            'totalQuestions' => $quiz->questions->count(),
            'isPreview' => $isPreview,
            'revealAnswers' => $isPreview || $quiz->revealsAnswersTo($attempt, $hasPassed),
            'nextLessonId' => $this->nextLessonId($course, $quiz),
            // ការធ្វើលើកទីប៉ុន្មាន និងរយៈពេលប្រើ (Preview មិនរក្សាទុក → គ្មាន)
            'attemptNumber' => $attempt->exists
                ? QuizAttempt::where('user_id', $attempt->user_id)->where('quiz_id', $quiz->id)->submitted()->where('id', '<=', $attempt->id)->count()
                : null,
            'durationSeconds' => $attempt->started_at && $attempt->submitted_at
                ? max(0, (int) $attempt->started_at->diffInSeconds($attempt->submitted_at))
                : null,
        ];
    }

    /**
     * មេរៀនបន្ទាប់ពីមេរៀនរបស់ Quiz (សម្រាប់ប៊ូតុង "បន្តទៅមេរៀនបន្ទាប់")
     */
    private function nextLessonId(Course $course, Quiz $quiz): ?int
    {
        if (! $quiz->lesson_id) {
            return null;
        }

        $ids = $course->sections()->with('lessons')->get()->flatMap->lessons->pluck('id')->values();
        $pos = $ids->search($quiz->lesson_id);

        return $pos === false ? null : $ids->get($pos + 1);
    }

    private function backToIntro(Quiz $quiz, string $message)
    {
        return redirect()->to($quiz->studentRoute('show'))->with('error', $message);
    }
}
