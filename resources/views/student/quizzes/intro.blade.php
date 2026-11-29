<x-app-layout>
    <x-slot name="title">{{ $quiz->title }}</x-slot>
    <x-slot name="header">
        <h2>{{ $quiz->isLessonQuiz() ? __('Lesson Quiz') : __('Final Quiz') }}</h2>
        <p class="text-sm text-slate-500 mt-0.5 truncate">{{ $quiz->isLessonQuiz() ? $quiz->lesson->title : $course->title }}</p>
    </x-slot>

    <div class="py-10 max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        @if($isPreview ?? false)
            <div class="flex items-center gap-2 p-3 rounded-xl bg-amber-100 ring-1 ring-amber-300 text-amber-900 text-sm font-semibold">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                {{ __('Preview mode — your answers are graded but not saved.') }}
            </div>
        @endif

        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-slate-500">
            <a href="{{ route('courses.show', $course->slug) }}" class="hover:text-indigo-600 truncate">{{ $course->title }}</a>
            <span>/</span>
            <a href="{{ route('student.learn', $quiz->isLessonQuiz() ? ['course' => $course->slug, 'lesson' => $quiz->lesson_id] : $course->slug) }}" class="hover:text-indigo-600">{{ $quiz->isLessonQuiz() ? $quiz->lesson->title : __('Classroom') }}</a>
            <span>/</span>
            <span class="text-slate-700 font-semibold">{{ $quiz->isLessonQuiz() ? __('Lesson Quiz') : __('Final Quiz') }}</span>
        </nav>

        <div class="bg-white rounded-2xl ring-1 ring-slate-200 shadow-sm overflow-hidden">
            <!-- Header -->
            <div class="relative overflow-hidden bg-gradient-to-br from-indigo-700 to-indigo-600 text-white p-6 sm:p-8">
                <div class="absolute inset-0 bg-dots opacity-40"></div>
                <div class="relative">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-white/15 ring-1 ring-white/25 text-xs font-semibold rounded-full">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                        {{ $quiz->isLessonQuiz() ? __('Lesson Quiz') : __('Course Final Quiz') }}
                    </span>
                    <h1 class="mt-3 text-2xl sm:text-3xl font-extrabold">{{ $quiz->title }}</h1>
                    <p class="mt-1 text-sm text-indigo-100">{{ $quiz->isLessonQuiz() ? __('Pass this quiz to complete the lesson and unlock the next one.') : __('Complete this assessment to verify your knowledge and unlock your course certificate.') }}</p>
                </div>
            </div>

            <!-- Info -->
            <div class="p-6 sm:p-8 space-y-6">
                @php
                    $canStart = $isPreview || $inProgress || ($quiz->isOpen() && ($attemptsLeft === null || $attemptsLeft > 0));
                    $fmt = fn ($d) => $d?->translatedFormat('d M Y, H:i');
                @endphp

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="p-4 rounded-xl bg-slate-50 ring-1 ring-slate-200 text-center">
                        <p class="text-2xl font-extrabold text-slate-900">{{ $quiz->questions_count }}</p>
                        <p class="text-xs text-slate-500 mt-0.5">{{ __('Questions') }}</p>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-50 ring-1 ring-slate-200 text-center">
                        <p class="text-2xl font-extrabold text-indigo-600">{{ $quiz->passing_score }}%</p>
                        <p class="text-xs text-slate-500 mt-0.5">{{ __('To pass') }}</p>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-50 ring-1 ring-slate-200 text-center">
                        <p class="text-2xl font-extrabold text-slate-900">{{ $quiz->time_limit_minutes ? $quiz->time_limit_minutes . "'" : '∞' }}</p>
                        <p class="text-xs text-slate-500 mt-0.5">{{ $quiz->time_limit_minutes ? __('Minutes') : __('No time limit') }}</p>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-50 ring-1 ring-slate-200 text-center">
                        <p class="text-2xl font-extrabold {{ $attemptsLeft === 0 ? 'text-rose-600' : 'text-slate-900' }}">{{ $attemptsLeft ?? '∞' }}</p>
                        <p class="text-xs text-slate-500 mt-0.5">{{ __('Attempts left') }}</p>
                    </div>
                </div>

                <!-- កាលវិភាគ -->
                @if($quiz->available_from || $quiz->available_until)
                    <div class="flex items-start gap-3 p-4 rounded-xl ring-1 {{ $quiz->isOpen() ? 'bg-indigo-50 ring-indigo-200 text-indigo-900' : 'bg-rose-50 ring-rose-200 text-rose-900' }} text-sm">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <div>
                            <p class="font-semibold">
                                @if($quiz->notOpenYet()) {{ __('Not open yet') }}
                                @elseif($quiz->isClosed()) {{ __('This quiz is closed.') }}
                                @else {{ __('Open now') }}
                                @endif
                            </p>
                            @if($quiz->available_from)<p>{{ __('Opens') }}: {{ $fmt($quiz->available_from) }}</p>@endif
                            @if($quiz->available_until)<p>{{ __('Closes') }}: {{ $fmt($quiz->available_until) }}</p>@endif
                        </div>
                    </div>
                @endif

                <ul class="space-y-2 text-sm text-slate-600">
                    @foreach(array_filter([
                        __('Each question has one correct answer.'),
                        $quiz->time_limit_minutes ? __('The timer starts when you click Start and keeps running if you leave. Your answers are submitted automatically when time is up.') : __('Answer every question before submitting.'),
                        __('Stay on this page while taking the quiz — leaving it is recorded.'),
                        $quiz->max_attempts ? null : __('Your best score counts — you can retake the quiz any time.'),
                    ]) as $rule)
                        <li class="flex items-start gap-2.5">
                            <svg class="w-5 h-5 text-indigo-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            {{ $rule }}
                        </li>
                    @endforeach
                </ul>

                @if($bestAttempt)
                    <!-- Best score -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 rounded-xl ring-1 {{ $bestAttempt->passed ? 'bg-emerald-50 ring-emerald-200' : 'bg-amber-50 ring-amber-200' }}">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider {{ $bestAttempt->passed ? 'text-emerald-700' : 'text-amber-700' }}">{{ __('Your best score') }}</p>
                            <div class="flex items-center gap-2.5 mt-1">
                                <span class="text-2xl font-extrabold text-slate-900">{{ $bestAttempt->score }}%</span>
                                <span class="px-2.5 py-0.5 text-xs font-bold rounded-full {{ $bestAttempt->passed ? 'bg-emerald-600 text-white' : 'bg-amber-500 text-white' }}">
                                    {{ $bestAttempt->passed ? __('Passed') : __('Not passed yet') }}
                                </span>
                            </div>
                        </div>
                        @if($lastAttempt)
                            <a href="{{ $quiz->studentRoute('result', [$lastAttempt->id]) }}"
                               class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 ring-1 ring-slate-300 text-sm font-semibold rounded-xl text-center transition">
                                {{ __('View last result') }}
                            </a>
                        @endif
                    </div>
                @endif

                <!-- Actions -->
                <div class="flex flex-col sm:flex-row gap-3 pt-2">
                    @if($canStart)
                        <a href="{{ $quiz->studentRoute('take') }}"
                           @if(! $inProgress && $quiz->time_limit_minutes && ! $isPreview) data-confirm="{{ __('The :min-minute timer starts now. Ready?', ['min' => $quiz->time_limit_minutes]) }}" data-confirm-title="{{ __('Start Quiz') }}" data-confirm-ok="{{ __('Start Quiz') }}" data-confirm-tone="primary" @endif
                           class="flex-1 inline-flex items-center justify-center gap-2 py-3.5 px-6 {{ $inProgress ? 'bg-amber-500 hover:bg-amber-600' : 'bg-indigo-600 hover:bg-indigo-700' }} text-white font-semibold text-sm rounded-xl shadow-sm transition">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M6.3 2.84A1.5 1.5 0 004 4.11v11.78a1.5 1.5 0 002.3 1.27l9.344-5.891a1.5 1.5 0 000-2.538L6.3 2.841z"/></svg>
                            {{ $inProgress ? __('Continue quiz') : ($bestAttempt ? __('Retake Quiz') : __('Start Quiz')) }}
                        </a>
                    @else
                        <span class="flex-1 inline-flex items-center justify-center py-3.5 px-6 bg-slate-200 text-slate-500 font-semibold text-sm rounded-xl cursor-not-allowed">
                            {{ $attemptsLeft === 0 ? __('No attempts left') : ($quiz->notOpenYet() ? __('Not open yet') : __('This quiz is closed.')) }}
                        </span>
                    @endif
                    @if($bestAttempt && $bestAttempt->passed)
                        <a href="{{ route('student.certificate.download', $course->slug) }}"
                           class="inline-flex items-center justify-center gap-2 py-3.5 px-6 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm rounded-xl shadow-sm transition">
                            🎓 {{ __('Download Certificate') }}
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
