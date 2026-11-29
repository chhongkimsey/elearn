<x-app-layout>
    <x-slot name="title">{{ __('Quiz Result') }}</x-slot>
    <x-slot name="header">
        <h2>{{ __('Quiz Result') }}</h2>
        <p class="text-sm text-slate-500 mt-0.5 truncate">
            @if($quiz->isLessonQuiz())
                {{ __('Lesson Quiz') }} · {{ __('Lesson') }}: {{ $quiz->lesson->title }}
            @else
                {{ __('Final Quiz') }} · {{ $course->title }}
            @endif
        </p>
    </x-slot>

    @php
        $passed = $attempt->passed;
        // រង្វង់ពិន្ទុ (SVG)៖ បរិមាត្រ = 2πr, r = 52
        $circumference = 2 * M_PI * 52;
        $offset = $circumference * (1 - $attempt->score / 100);
        // ការធ្វើតេស្តចាស់ៗ (មុនមានតារាង quiz_attempt_answers) គ្មានចម្លើយលម្អិតទេ
        $hasDetails = $answersByQuestion->isNotEmpty();
        // URL ត្រឡប់ទៅថ្នាក់រៀន (មេរៀនរបស់ Quiz ឬ Classroom)
        $classroomUrl = route('student.learn', $quiz->isLessonQuiz() ? ['course' => $course->slug, 'lesson' => $quiz->lesson_id] : $course->slug);
        $perfect = $attempt->score >= 100;
        $btnPrimary = 'px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-sm transition';
        $btnSecondary = 'px-5 py-2.5 bg-white ring-1 ring-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-semibold rounded-xl transition';
        $btnLink = 'px-4 py-2.5 text-sm font-semibold text-slate-600 hover:text-slate-900 rounded-xl hover:bg-slate-100 transition';
        // រយៈពេលប្រើ (នាទី:វិនាទី)
        $timeTaken = isset($durationSeconds) && $durationSeconds !== null
            ? ($durationSeconds >= 60 ? floor($durationSeconds / 60) . 'm ' . ($durationSeconds % 60) . 's' : $durationSeconds . 's')
            : null;
    @endphp

    <div class="py-8 max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        @if($isPreview ?? false)
            <div class="flex items-center gap-2 p-3 rounded-xl bg-amber-100 ring-1 ring-amber-300 text-amber-900 text-sm font-semibold">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                {{ __('Preview mode — your answers are graded but not saved.') }}
            </div>
        @endif

        <!-- ពិន្ទុសង្ខេប -->
        <div class="bg-white rounded-2xl ring-1 ring-slate-200 shadow-sm overflow-hidden">
            <div class="p-6 sm:p-8 flex flex-col sm:flex-row items-center gap-6 {{ $passed ? 'bg-gradient-to-br from-emerald-50 to-white' : 'bg-gradient-to-br from-rose-50 to-white' }}">
                <div class="relative w-32 h-32 shrink-0">
                    <svg class="w-full h-full -rotate-90" viewBox="0 0 120 120">
                        <circle cx="60" cy="60" r="52" fill="none" stroke-width="10" class="stroke-slate-200"/>
                        <circle cx="60" cy="60" r="52" fill="none" stroke-width="10" stroke-linecap="round"
                                class="{{ $passed ? 'stroke-emerald-500' : 'stroke-rose-500' }}"
                                stroke-dasharray="{{ $circumference }}" stroke-dashoffset="{{ $offset }}"/>
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <span class="text-3xl font-extrabold {{ $passed ? 'text-emerald-600' : 'text-rose-600' }}">{{ $attempt->score }}%</span>
                        @if($hasDetails)
                            <span class="text-[11px] text-slate-500">{{ $correctCount }}/{{ $totalQuestions }}</span>
                        @endif
                    </div>
                </div>

                <div class="text-center sm:text-left space-y-2">
                    <span class="inline-block px-3 py-1 rounded-full text-xs font-bold {{ $passed ? 'bg-emerald-600 text-white' : 'bg-rose-600 text-white' }}">
                        {{ $passed ? '✓ ' . __('Passed') : '✗ ' . __('Not passed') }}
                    </span>
                    <h1 class="text-2xl font-extrabold text-slate-900">
                        {{ $passed ? __('Congratulations! You passed the quiz.') : __('Almost there — review and try again.') }}
                    </h1>
                    <p class="text-sm text-slate-500">
                        {{ __('Passing score: :score%', ['score' => $quiz->passing_score]) }} • {{ ($attempt->submitted_at ?? $attempt->created_at)->translatedFormat('d M Y, H:i') }}
                        @if($attemptNumber ?? null)
                            • {{ __('Attempt #:number', ['number' => $attemptNumber]) }}
                        @endif
                        @if($timeTaken)
                            • {{ __('Time taken: :time', ['time' => $timeTaken]) }}
                        @endif
                        @if($attempt->tab_switches)
                            • <span class="text-amber-600 font-semibold">{{ trans_choice('Left the quiz page :count time|Left the quiz page :count times', $attempt->tab_switches, ['count' => $attempt->tab_switches]) }}</span>
                        @endif
                    </p>
                </div>
            </div>

            <div class="p-5 border-t border-slate-100 flex flex-wrap items-center justify-center sm:justify-start gap-3">
                @if($passed && $quiz->isLessonQuiz())
                    {{-- Quiz មេរៀន ជាប់៖ ប៊ូតុងចម្បង = ទៅមេរៀនបន្ទាប់ (ឬត្រឡប់ទៅថ្នាក់ បើជាមេរៀនចុងក្រោយ) --}}
                    @if($nextLessonId)
                        <a href="{{ route('student.learn', ['course' => $course->slug, 'lesson' => $nextLessonId]) }}" class="{{ $btnPrimary }}">{{ __('Next Lesson') }} →</a>
                    @else
                        <a href="{{ $classroomUrl }}" class="{{ $btnPrimary }}">← {{ __('Back to Classroom') }}</a>
                    @endif
                    @unless($perfect)
                        <a href="{{ $quiz->studentRoute('take') }}" class="{{ $btnSecondary }}">{{ __('Retake Quiz') }}</a>
                    @endunless
                @elseif($passed)
                    {{-- Quiz ចុងវគ្គ ជាប់៖ ទាញយកវិញ្ញាបនបត្រ --}}
                    @unless($isPreview ?? false)
                        <a href="{{ route('student.certificate.download', $course->slug) }}" class="{{ $btnPrimary }}">🎓 {{ __('Download Certificate') }}</a>
                    @endunless
                    @unless($perfect)
                        <a href="{{ $quiz->studentRoute('take') }}" class="{{ $btnSecondary }}">{{ __('Retake Quiz') }}</a>
                    @endunless
                    <a href="{{ $classroomUrl }}" class="{{ $btnLink }}">← {{ __('Back to Classroom') }}</a>
                @else
                    {{-- មិនជាប់៖ ប៊ូតុងចម្បង = សាកម្តងទៀត --}}
                    <a href="{{ $quiz->studentRoute('take') }}" class="{{ $btnPrimary }}">{{ __('Try Again') }}</a>
                    <a href="{{ $classroomUrl }}" class="{{ $btnLink }}">← {{ $quiz->isLessonQuiz() ? __('Back to lesson') : __('Back to Classroom') }}</a>
                @endif
            </div>
        </div>

        @unless($hasDetails)
            <div class="p-5 rounded-2xl bg-slate-100 ring-1 ring-slate-200 text-sm text-slate-600">
                {{ __('Detailed answers are not available for this older attempt. Retake the quiz to see a full answer review.') }}
            </div>
        @endunless

        @if(! ($revealAnswers ?? true))
            <div class="p-4 rounded-xl bg-slate-100 ring-1 ring-slate-200 text-sm text-slate-600 flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M3 3l18 18"/></svg>
                {{ $quiz->show_answers === 'after_pass' ? __('Correct answers will be shown after you pass this quiz.') : __('Your instructor has hidden the correct answers for this quiz.') }}
            </div>
        @endif

        <!-- ពិនិត្យចម្លើយ -->
        @if($hasDetails)
        <div class="space-y-4" x-data="{ onlyWrong: false }">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold text-slate-900">{{ __('Answer Review') }}</h2>
                @if($correctCount < $totalQuestions)
                    <label class="inline-flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
                        <input type="checkbox" x-model="onlyWrong" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        {{ __('Show only wrong answers') }} ({{ $totalQuestions - $correctCount }})
                    </label>
                @endif
            </div>

            @foreach($quiz->questions as $index => $q)
                @php
                    $userAnswer = $answersByQuestion->get($q->id);
                    $selectedOpt = $userAnswer?->selected_option;
                    $isCorrect = $userAnswer?->is_correct ?? false;
                @endphp

                <div x-show="!onlyWrong || {{ $isCorrect ? 'false' : 'true' }}" class="bg-white p-5 sm:p-6 rounded-2xl ring-1 {{ $isCorrect ? 'ring-emerald-200' : 'ring-rose-200' }} space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <span class="w-8 h-8 rounded-lg text-sm font-extrabold flex items-center justify-center shrink-0 {{ $isCorrect ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">{{ $index + 1 }}</span>
                            <p class="font-semibold text-slate-900 pt-1">{{ $q->question }}</p>
                        </div>
                        <span class="px-2.5 py-1 text-[11px] font-bold rounded-full shrink-0 {{ $isCorrect ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                            {{ $isCorrect ? '✓ ' . __('Correct') : '✗ ' . __('Wrong') }}
                        </span>
                    </div>

                    <div class="grid gap-2 sm:pl-11 text-sm">
                        @foreach(['a', 'b', 'c', 'd'] as $opt)
                            @php
                                $thisSelected = $selectedOpt === $opt;
                                // លាក់ចម្លើយត្រឹមត្រូវ បើគ្រូកំណត់មិនឱ្យបង្ហាញ (បង្ហាញតែពេលសិស្សឆ្លើយត្រូវ)
                                $thisCorrect = $q->correct_option === $opt && (($revealAnswers ?? true) || $thisSelected);
                                $row = $thisCorrect ? 'ring-emerald-500 bg-emerald-50 text-emerald-900'
                                    : ($thisSelected ? 'ring-rose-400 bg-rose-50 text-rose-900' : 'ring-slate-200 text-slate-600');
                            @endphp
                            <div class="flex items-center justify-between gap-3 p-3 rounded-xl ring-1 {{ $row }}">
                                <span class="flex items-center gap-3">
                                    <span class="w-6 h-6 rounded-full text-[11px] font-bold uppercase flex items-center justify-center shrink-0
                                                 {{ $thisCorrect ? 'bg-emerald-600 text-white' : ($thisSelected ? 'bg-rose-500 text-white' : 'ring-1 ring-slate-300 text-slate-500') }}">{{ $opt }}</span>
                                    {{ $q->{'option_' . $opt} }}
                                </span>
                                <span class="text-xs font-semibold shrink-0">
                                    @if($thisCorrect && $thisSelected) {{ __('Your answer') }} ✓
                                    @elseif($thisCorrect) {{ __('Correct answer') }}
                                    @elseif($thisSelected) {{ __('Your answer') }} ✗
                                    @endif
                                </span>
                            </div>
                        @endforeach
                    </div>

                    @if($q->explanation && (($revealAnswers ?? true) || $isCorrect))
                        <div class="sm:ml-11 flex items-start gap-2.5 p-3.5 rounded-xl bg-sky-50 ring-1 ring-sky-100 text-sm text-sky-900">
                            <svg class="w-4 h-4 mt-0.5 shrink-0 text-sky-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/></svg>
                            <p><span class="font-semibold">{{ __('Explanation') }}:</span> {{ $q->explanation }}</p>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
        @endif
    </div>
</x-app-layout>
