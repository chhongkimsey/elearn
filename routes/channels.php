<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// Channel ឯកជនសម្រាប់ការពិភាក្សាមេរៀន — តែអ្នកដែលមានសិទ្ធិចូលរៀនវគ្គ
Broadcast::channel('lesson.{lessonId}', function ($user, $lessonId) {
    $course = \App\Models\Lesson::find($lessonId)?->section?->course;

    return $course !== null && $course->canBeAccessedBy($user);
});

// Channel ឯកជនសម្រាប់ការសន្ទនា Chat — តែអ្នកចូលរួមប៉ុណ្ណោះ
Broadcast::channel('conversation.{conversationId}', function ($user, $conversationId) {
    return \App\Models\Conversation::find($conversationId)?->hasParticipant($user) ?? false;
});
