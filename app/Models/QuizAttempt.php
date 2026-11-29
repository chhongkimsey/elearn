<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class QuizAttempt extends Model
{
    protected $fillable = ['user_id', 'quiz_id', 'score', 'passed', 'started_at', 'submitted_at', 'tab_switches'];

    protected $casts = [
        'passed' => 'boolean',
        'started_at' => 'datetime',
        'submitted_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function quiz()
    {
        return $this->belongsTo(Quiz::class);
    }

    public function answers()
    {
        return $this->hasMany(QuizAttemptAnswer::class, 'quiz_attempt_id');
    }

    /** ការធ្វើតេស្តដែលបានបញ្ជូនរួច */
    public function scopeSubmitted(Builder $query): Builder
    {
        return $query->whereNotNull('submitted_at');
    }

    /** ការធ្វើតេស្តដែលកំពុងធ្វើ (មិនទាន់បញ្ជូន) */
    public function scopeInProgress(Builder $query): Builder
    {
        return $query->whereNull('submitted_at');
    }

    /** ពេលផុតម៉ោង (null = គ្មានកំណត់ពេល) */
    public function deadline(): ?Carbon
    {
        $limit = $this->quiz?->time_limit_minutes;

        return $limit && $this->started_at ? $this->started_at->copy()->addMinutes($limit) : null;
    }

    public function isOverdue(): bool
    {
        $deadline = $this->deadline();

        return $deadline !== null && now()->gt($deadline->copy()->addSeconds(Quiz::GRACE_SECONDS));
    }
}
