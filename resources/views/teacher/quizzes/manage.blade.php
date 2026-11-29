<x-app-layout>
    <x-slot name="title">{{ $lesson ? __('Lesson Quiz') : __('Final Quiz') }} — {{ $lesson->title ?? $course->title }}</x-slot>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <a href="{{ route('teacher.courses.edit', $course->id) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-indigo-600 hover:underline max-w-full">
                    ← <span class="truncate">{{ __('Back to course') }}: {{ $course->title }}</span>
                </a>
                <h2 class="mt-0.5">{{ $lesson ? __('Lesson Quiz') : __('Final Quiz') }}</h2>
                @if($lesson)
                    <p class="text-sm text-slate-500 truncate">{{ __('Lesson') }}: {{ $lesson->title }}</p>
                @endif
            </div>
            @if($quiz && $quiz->questions->count())
                <a href="{{ $quiz->studentRoute('show') }}" class="px-4 py-2 bg-white ring-1 ring-slate-300 hover:bg-slate-50 text-slate-700 text-sm font-semibold rounded-xl transition">{{ __('Preview as Student') }}</a>
            @endif
        </div>
    </x-slot>

    @php
        // ការកំណត់ Advanced៖ បើកដោយស្វ័យប្រវត្តិ បើមានតម្លៃរួច ឬមាន error នៅផ្នែកនោះ
        $advancedFields = ['available_from', 'available_until', 'time_limit_minutes', 'max_attempts', 'show_answers'];
        $hasAdvanced = $quiz && ($quiz->available_from || $quiz->available_until || $quiz->time_limit_minutes || $quiz->max_attempts
            || $quiz->shuffle_questions || $quiz->shuffle_options || $quiz->show_answers !== 'always');
        $advancedOpen = $hasAdvanced || collect($advancedFields)->contains(fn ($f) => $errors->has($f));
        $timeLimit = old('time_limit_minutes', $quiz->time_limit_minutes ?? '');
        $maxAttempts = old('max_attempts', $quiz->max_attempts ?? '');
        $passing = (int) old('passing_score', $quiz->passing_score ?? 70);
        $hasQuestions = $quiz && $quiz->questions->count() > 0;
        // ប្រអប់ toggle (កម្ពស់ស្មើគ្នា)
        $toggleRow = 'flex items-center justify-between gap-3 p-3.5 rounded-xl bg-white ring-1 ring-slate-200 cursor-pointer';
        $switch = 'relative w-10 h-6 rounded-full transition shrink-0';
        $knob = 'absolute top-0.5 left-0.5 w-5 h-5 rounded-full bg-white shadow transition';
    @endphp

    <div class="py-8 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        <!-- ជំហានការងារ៖ ១ ការកំណត់ → ២ សំណួរ -->
        <ol class="flex items-center gap-2 text-sm font-semibold" aria-label="{{ __('Steps') }}">
            <li class="flex items-center gap-2 {{ $quiz ? 'text-indigo-700' : 'text-slate-900' }}">
                <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs {{ $quiz ? 'bg-indigo-100 text-indigo-700' : 'bg-indigo-600 text-white' }}">{!! $quiz ? '&#10003;' : '1' !!}</span>
                {{ __('Quiz Settings') }}
            </li>
            <li class="flex-1 max-w-16 h-px {{ $quiz ? 'bg-indigo-300' : 'bg-slate-200' }}"></li>
            <li class="flex items-center gap-2 {{ $quiz ? 'text-slate-900' : 'text-slate-400' }}">
                <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs {{ $hasQuestions ? 'bg-indigo-100 text-indigo-700' : ($quiz ? 'bg-indigo-600 text-white' : 'bg-slate-200 text-slate-500') }}">{!! $hasQuestions ? '&#10003;' : '2' !!}</span>
                {{ __('Add Questions') }}
            </li>
        </ol>

        @if($errors->any())
            <div class="p-4 rounded-xl bg-rose-50 ring-1 ring-rose-200 text-sm text-rose-700">
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <!-- ការកំណត់ Quiz -->
        <section class="bg-white p-6 rounded-2xl ring-1 ring-slate-200">
            <div class="flex items-start gap-3 mb-5">
                <span class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </span>
                <div>
                    <h3 class="font-bold text-slate-900">{{ __('Quiz Settings') }}</h3>
                    @if($lesson)
                        <p class="text-xs text-slate-500">🔒 {{ __('Students must pass this quiz to complete the lesson and unlock the next lessons.') }}</p>
                    @elseif(! $quiz)
                        <p class="text-xs text-slate-500">{{ __('Save the settings first, then add questions.') }}</p>
                    @endif
                </div>
            </div>

            <form action="{{ $lesson ? route('teacher.lesson-quiz.store', $lesson->id) : route('teacher.quiz.store', $course->id) }}" method="POST" class="space-y-5"
                  x-data="{
                      advanced: {{ $advancedOpen ? 'true' : 'false' }},
                      score: {{ $passing }},
                      limitTime: {{ $timeLimit !== '' && $timeLimit !== null ? 'true' : 'false' }}, minutes: @js((string) $timeLimit),
                      limitAttempts: {{ $maxAttempts !== '' && $maxAttempts !== null ? 'true' : 'false' }}, attempts: @js((string) $maxAttempts),
                  }">
                @csrf

                <!-- មូលដ្ឋាន៖ ចំណងជើង + ពិន្ទុជាប់ -->
                <div class="grid sm:grid-cols-5 gap-4">
                    <div class="sm:col-span-3">
                        <x-input-label for="title" :value="__('Quiz Title')" />
                        <x-text-input id="title" name="title" class="mt-1.5 w-full" required :value="old('title', $quiz->title ?? ($lesson ? $lesson->title . ' - Quiz' : $course->title . ' - Final Assessment'))" />
                    </div>
                    <div class="sm:col-span-2">
                        <x-input-label for="passing_score" :value="__('Passing Score (%)')" />
                        <x-text-input id="passing_score" type="number" name="passing_score" min="1" max="100" class="mt-1.5 w-full" required x-model.number="score" />
                        <!-- ជ្រើសរហ័ស -->
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach([50, 70, 80, 100] as $preset)
                                <button type="button" @click="score = {{ $preset }}"
                                        class="px-2.5 py-1 rounded-lg text-xs font-semibold transition"
                                        :class="score === {{ $preset }} ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'">{{ $preset }}%</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- ការកំណត់បន្ថែម (Advanced) — បិទជាលំនាំដើម -->
                <div class="rounded-xl ring-1 ring-slate-200 overflow-hidden">
                    <button type="button" @click="advanced = !advanced" :aria-expanded="advanced"
                            class="w-full flex items-center justify-between gap-3 px-4 py-3 bg-slate-50 hover:bg-slate-100 text-left transition">
                        <span>
                            <span class="block text-sm font-semibold text-slate-800">{{ __('Advanced Settings') }}</span>
                            <span class="block text-xs text-slate-500">{{ __('Schedule, time limit, attempts, shuffling and answer review') }}</span>
                        </span>
                        <svg class="w-5 h-5 text-slate-400 transition-transform" :class="advanced && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>

                    <div x-show="advanced" x-transition.opacity x-cloak class="p-4 space-y-5 border-t border-slate-200 bg-slate-50/50">
                        <!-- កាលវិភាគ -->
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <x-input-label for="available_from" :value="__('Opens (optional)')" />
                                <x-text-input id="available_from" type="datetime-local" name="available_from" class="mt-1.5 w-full"
                                              :value="old('available_from', $quiz?->available_from?->format('Y-m-d\TH:i'))" />
                            </div>
                            <div>
                                <x-input-label for="available_until" :value="__('Closes / deadline (optional)')" />
                                <x-text-input id="available_until" type="datetime-local" name="available_until" class="mt-1.5 w-full"
                                              :value="old('available_until', $quiz?->available_until?->format('Y-m-d\TH:i'))" />
                            </div>
                        </div>

                        <!-- ពេលវេលា និងចំនួនដង (Toggle → ទើបបង្ហាញប្រអប់លេខ; បិទ = គ្មានកំណត់) -->
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <label class="{{ $toggleRow }}">
                                    <span class="text-sm font-medium text-slate-700">{{ __('Limit time') }}</span>
                                    <input type="checkbox" class="sr-only peer" x-model="limitTime">
                                    <span class="{{ $switch }}" :class="limitTime ? 'bg-indigo-600' : 'bg-slate-300'"><span class="{{ $knob }}" :class="limitTime && 'translate-x-4'"></span></span>
                                </label>
                                <input type="hidden" name="time_limit_minutes" :value="limitTime ? minutes : ''">
                                <div x-show="limitTime" x-cloak class="flex items-center gap-2">
                                    <x-text-input type="number" min="1" max="600" class="w-28" x-model="minutes" x-bind:required="limitTime" aria-label="{{ __('Time limit (minutes)') }}" />
                                    <span class="text-sm text-slate-500">{{ __('minutes') }}</span>
                                </div>
                                <p x-show="!limitTime" class="text-xs text-slate-500">{{ __('No time limit') }}</p>
                            </div>
                            <div class="space-y-2">
                                <label class="{{ $toggleRow }}">
                                    <span class="text-sm font-medium text-slate-700">{{ __('Limit attempts') }}</span>
                                    <input type="checkbox" class="sr-only peer" x-model="limitAttempts">
                                    <span class="{{ $switch }}" :class="limitAttempts ? 'bg-indigo-600' : 'bg-slate-300'"><span class="{{ $knob }}" :class="limitAttempts && 'translate-x-4'"></span></span>
                                </label>
                                <input type="hidden" name="max_attempts" :value="limitAttempts ? attempts : ''">
                                <div x-show="limitAttempts" x-cloak class="flex items-center gap-2">
                                    <x-text-input type="number" min="1" max="50" class="w-28" x-model="attempts" x-bind:required="limitAttempts" aria-label="{{ __('Max attempts') }}" />
                                    <span class="text-sm text-slate-500">{{ __('attempts') }}</span>
                                </div>
                                <p x-show="!limitAttempts" class="text-xs text-slate-500">{{ __('Unlimited attempts') }}</p>
                                @if($lesson)
                                    <p x-show="limitAttempts" x-cloak class="text-xs text-amber-700">⚠ {{ __('A student who uses all attempts without passing cannot unlock the next lessons.') }}</p>
                                @endif
                            </div>
                        </div>

                        <!-- ការលាយ (Toggle ជួរតែមួយ កម្ពស់ស្មើគ្នា) -->
                        <div class="grid sm:grid-cols-2 gap-4">
                            @foreach(['shuffle_questions' => __('Shuffle questions'), 'shuffle_options' => __('Shuffle answer options')] as $name => $label)
                                <label class="{{ $toggleRow }}" x-data="{ on: {{ old($name, $quiz->$name ?? false) ? 'true' : 'false' }} }">
                                    <span class="text-sm font-medium text-slate-700">{{ $label }}</span>
                                    <input type="checkbox" name="{{ $name }}" value="1" class="sr-only" x-model="on">
                                    <span class="{{ $switch }}" :class="on ? 'bg-indigo-600' : 'bg-slate-300'"><span class="{{ $knob }}" :class="on && 'translate-x-4'"></span></span>
                                </label>
                            @endforeach
                        </div>

                        <!-- បង្ហាញចម្លើយត្រឹមត្រូវ -->
                        <div>
                            <x-input-label for="show_answers" :value="__('Show correct answers to students')" />
                            <select id="show_answers" name="show_answers" class="mt-1.5 w-full sm:w-80 rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @foreach(['always' => __('After submitting (default)'), 'after_pass' => __('Only after passing'), 'never' => __('Never')] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('show_answers', $quiz->show_answers ?? 'always') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <p class="mt-2 text-xs text-slate-500">{{ __('Students who leave the quiz page are counted and shown to you in the student progress report.') }}</p>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <x-primary-button>
                        @if($quiz)
                            {{ __('Save Settings') }}
                        @else
                            {{ __('Save & Add Questions') }} →
                        @endif
                    </x-primary-button>
                </div>
            </form>
        </section>

        @if($quiz)
            <!-- បន្ថែមសំណួរ -->
            <section id="add-question" class="bg-white p-6 rounded-2xl ring-1 ring-slate-200 scroll-mt-24" x-data="{ correct: '{{ old('correct_option', 'a') }}' }">
                <div class="flex items-center gap-3 mb-5">
                    <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    </span>
                    <div>
                        <h3 class="font-bold text-slate-900">{{ __('Add Question') }}</h3>
                        <p class="text-xs text-slate-500">{{ __('Select the circle next to the correct answer.') }}</p>
                    </div>
                </div>
                <form action="{{ route('teacher.quiz.questions.store', $quiz->id) }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <x-input-label for="question" :value="__('Question')" />
                        <textarea id="question" name="question" rows="2" required placeholder="{{ __('Type your question...') }}"
                                  class="mt-1.5 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('question') }}</textarea>
                    </div>
                    <input type="hidden" name="correct_option" :value="correct">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @foreach(['a', 'b', 'c', 'd'] as $opt)
                            <div class="flex items-center gap-2 p-1.5 pl-2 rounded-xl ring-1 transition"
                                 :class="correct === '{{ $opt }}' ? 'ring-2 ring-emerald-500 bg-emerald-50' : 'ring-slate-200'">
                                <button type="button" @click="correct = '{{ $opt }}'" title="{{ __('Mark as correct') }}"
                                        class="w-7 h-7 rounded-full text-xs font-bold uppercase flex items-center justify-center shrink-0 transition"
                                        :class="correct === '{{ $opt }}' ? 'bg-emerald-600 text-white' : 'ring-1 ring-slate-300 text-slate-500 hover:ring-emerald-400'">
                                    <span x-show="correct !== '{{ $opt }}'">{{ $opt }}</span>
                                    <svg x-show="correct === '{{ $opt }}'" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </button>
                                <input type="text" name="option_{{ $opt }}" value="{{ old('option_' . $opt) }}" required placeholder="{{ __('Option') }} {{ strtoupper($opt) }}"
                                       class="flex-1 min-w-0 border-0 bg-transparent text-sm focus:ring-0 px-1">
                            </div>
                        @endforeach
                    </div>
                    <!-- ការពន្យល់ (ស្រេចចិត្ត) — សិស្សឃើញក្នុងទំព័រលទ្ធផល -->
                    <div>
                        <x-input-label for="explanation" :value="__('Explanation (optional)')" />
                        <textarea id="explanation" name="explanation" rows="2" maxlength="2000" placeholder="{{ __('Why is this the correct answer? Students see this after submitting.') }}"
                                  class="mt-1.5 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('explanation') }}</textarea>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">+ {{ __('Add Question') }}</button>
                    </div>
                </form>
            </section>

            <!-- បញ្ជីសំណួរ -->
            <section class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-bold text-slate-900">{{ __('Questions') }}</h3>
                    <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700">{{ trans_choice(':count question|:count questions', $quiz->questions->count(), ['count' => $quiz->questions->count()]) }}</span>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($quiz->questions as $index => $q)
                        <div class="p-5 sm:px-6 flex justify-between items-start gap-4">
                            <div class="flex items-start gap-3 min-w-0">
                                <span class="w-7 h-7 rounded-lg bg-slate-100 text-slate-600 text-xs font-bold flex items-center justify-center shrink-0">{{ $index + 1 }}</span>
                                <div class="min-w-0 space-y-2">
                                    <p class="font-semibold text-slate-900 text-sm">{{ $q->question }}</p>
                                    <div class="grid sm:grid-cols-2 gap-x-6 gap-y-1 text-xs">
                                        @foreach(['a', 'b', 'c', 'd'] as $opt)
                                            <span class="flex items-center gap-1.5 {{ $q->correct_option === $opt ? 'text-emerald-700 font-semibold' : 'text-slate-500' }}">
                                                <span class="uppercase">{{ $opt }})</span> {{ $q->{'option_' . $opt} }}
                                                @if($q->correct_option === $opt) ✓ @endif
                                            </span>
                                        @endforeach
                                    </div>
                                    @if($q->explanation)
                                        <p class="text-xs text-sky-800 bg-sky-50 rounded-lg px-2.5 py-1.5">💡 {{ $q->explanation }}</p>
                                    @endif
                                </div>
                            </div>
                            <form action="{{ route('teacher.quiz.questions.destroy', $q->id) }}" method="POST" data-confirm="{{ __('Delete this question?') }}" data-confirm-ok="{{ __('Delete') }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="p-2 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition" title="{{ __('Delete') }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </form>
                        </div>
                    @empty
                        <p class="p-8 text-center text-sm text-slate-400">{{ __('No questions added yet.') }}</p>
                    @endforelse
                </div>
            </section>
        @endif
    </div>
</x-app-layout>
