<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Quiz extends Model
{
    // របៀបបង្ហាញចម្លើយត្រឹមត្រូវ ក្រោយធ្វើតេស្ត
    public const SHOW_ANSWERS = ['always', 'after_pass', 'never'];

    // ពេលបន្ថែម (វិនាទី) ក្រោយផុតម៉ោង — សម្រាប់ការយឺតនៃបណ្តាញ
    public const GRACE_SECONDS = 60;

    protected $fillable = [
        'course_id', 'lesson_id', 'title', 'passing_score',
        'available_from', 'available_until', 'time_limit_minutes', 'max_attempts',
        'shuffle_questions', 'shuffle_options', 'show_answers',
    ];

    protected $casts = [
        'available_from' => 'datetime',
        'available_until' => 'datetime',
        'shuffle_questions' => 'boolean',
        'shuffle_options' => 'boolean',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    /** មេរៀនដែល Quiz នេះជាកម្មសិទ្ធិ (null = Quiz ចុងវគ្គ) */
    public function lesson()
    {
        return $this->belongsTo(Lesson::class);
    }

    public function isLessonQuiz(): bool
    {
        return $this->lesson_id !== null;
    }

    /**
     * URL ខាងសិស្ស (show / take / submit / result) — Quiz មេរៀន និង Quiz ចុងវគ្គ មាន route ផ្សេងគ្នា
     */
    public function studentRoute(string $action, array $extra = []): string
    {
        $slug = $this->course->slug;

        return $this->lesson_id
            ? route("student.lesson-quiz.{$action}", [$slug, $this->lesson_id, ...$extra])
            : route("student.quiz.{$action}", [$slug, ...$extra]);
    }

    public function questions()
    {
        return $this->hasMany(QuizQuestion::class);
    }

    public function attempts()
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function notOpenYet(): bool
    {
        return $this->available_from !== null && now()->lt($this->available_from);
    }

    public function isClosed(): bool
    {
        return $this->available_until !== null && now()->gt($this->available_until);
    }

    public function isOpen(): bool
    {
        return ! $this->notOpenYet() && ! $this->isClosed();
    }

    /**
     * សំណួរតាមលំដាប់សម្រាប់ការធ្វើតេស្តមួយ — លាយដោយ seed ថេរ ដើម្បីឱ្យ refresh ទំព័រ លំដាប់នៅដដែល
     */
    public function orderedQuestions(int $seed): Collection
    {
        $questions = $this->questions->values();

        return $this->shuffle_questions
            ? $questions->sortBy(fn ($q) => self::stableKey($seed, $q->id))->values()
            : $questions;
    }

    /**
     * លេខសម្រាប់តម្រៀបដែលថេរ (seed ដូចគ្នា → លំដាប់ដូចគ្នា រាល់ពេល refresh)
     */
    private static function stableKey(int $seed, int|string $item): string
    {
        return md5($seed . ':' . $item);
    }

    /**
     * លំដាប់ជម្រើស a-d សម្រាប់សំណួរមួយ (តម្លៃនៅតែជា a/b/c/d ដើម្បីដាក់ពិន្ទុត្រឹមត្រូវ)
     */
    public function optionOrder(QuizQuestion $question, int $seed): array
    {
        $options = collect(['a', 'b', 'c', 'd']);

        return $this->shuffle_options
            ? $options->sortBy(fn ($o) => self::stableKey($seed + $question->id, $o))->values()->all()
            : $options->all();
    }

    /**
     * តើបង្ហាញចម្លើយត្រឹមត្រូវក្នុងទំព័រលទ្ធផលបានទេ
     */
    public function revealsAnswersTo(?QuizAttempt $attempt, bool $userHasPassed): bool
    {
        return match ($this->show_answers) {
            'never'      => false,
            'after_pass' => $userHasPassed || ($attempt?->passed ?? false),
            default      => true,
        };
    }
}
