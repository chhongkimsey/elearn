<x-app-layout>
    <x-slot name="title">{{ $quiz->title }}</x-slot>
    <x-slot name="header">
        <h2>{{ $quiz->isLessonQuiz() ? __('Lesson Quiz') : __('Final Quiz') }}</h2>
        <p class="text-sm text-slate-500 mt-0.5 truncate">{{ $quiz->isLessonQuiz() ? $quiz->lesson->title : $course->title }}</p>
    </x-slot>

    @php $total = $questions->count(); @endphp

    <div x-data="quizTaker({{ $total }}, {{ $secondsLeft ?? 'null' }})" x-init="start()">

        <!-- របារវឌ្ឍនភាព + ម៉ោង (ជាប់ខាងលើ ក្រោម navbar) -->
        <div class="sticky top-16 z-30 bg-white/95 backdrop-blur border-b border-slate-200">
            <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-3 flex items-center gap-4">
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-bold text-slate-900 truncate">{{ $quiz->title }}</p>
                    <div class="mt-1.5 flex items-center gap-3">
                        <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-indigo-600 rounded-full transition-all duration-300" :style="`width: ${total ? Math.round(answered / total * 100) : 0}%`"></div>
                        </div>
                        <span class="text-xs font-semibold text-slate-600 shrink-0"><span x-text="answered">0</span>/{{ $total }}</span>
                    </div>
                </div>

                @if($secondsLeft !== null)
                    <!-- ម៉ោងរាប់ថយក្រោយ -->
                    <div class="shrink-0 flex items-center gap-1.5 px-3 py-1.5 rounded-lg font-mono text-sm font-bold"
                         :class="remaining <= 60 ? 'bg-rose-100 text-rose-700 animate-pulse' : (remaining <= 300 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700')">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span x-text="clock()"></span>
                    </div>
                @endif

                <a href="{{ $quiz->studentRoute('show') }}" class="shrink-0 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 rounded-lg hover:bg-slate-100"
                   @click="leaving = true"
                   data-confirm="{{ $secondsLeft !== null ? __('Leave the quiz? The timer keeps running.') : __('Leave the quiz? Your answers will be lost.') }}" data-confirm-ok="{{ __('Leave') }}">{{ __('Cancel') }}</a>
            </div>
        </div>

        <div class="py-8 max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">
            @if($isPreview)
                <div class="flex items-center gap-2 p-3 rounded-xl bg-amber-100 ring-1 ring-amber-300 text-amber-900 text-sm font-semibold">
                    {{ __('Preview mode — your answers are graded but not saved.') }}
                </div>
            @endif

            <!-- ការព្រមាន ពេលចាកចេញពីទំព័រ -->
            <div x-show="switches > 0" x-cloak class="flex items-center gap-2 p-3 rounded-xl bg-rose-50 ring-1 ring-rose-200 text-rose-800 text-sm">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"/></svg>
                <span>{{ __('You left the quiz page') }} <strong x-text="switches"></strong> {{ __('time(s). Your instructor can see this.') }}</span>
            </div>

            <form id="quiz-form" x-ref="form" action="{{ $quiz->studentRoute('submit') }}" method="POST" class="space-y-5"
                  @change="count()"
                  data-confirm="{{ __('Submit your answers now?') }}" data-confirm-ok="{{ __('Submit Answers') }}" data-confirm-tone="primary"
                  @submit="leaving = true">
                @csrf
                <input type="hidden" name="tab_switches" :value="switches">

                @foreach($questions as $index => $q)
                    <fieldset class="bg-white p-5 sm:p-6 rounded-2xl ring-1 ring-slate-200 shadow-sm space-y-4">
                        <legend class="sr-only">{{ __('Question') }} {{ $index + 1 }}</legend>
                        <div class="flex items-start gap-3">
                            <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-700 text-sm font-extrabold flex items-center justify-center shrink-0">{{ $index + 1 }}</span>
                            <p class="font-semibold text-slate-900 leading-relaxed pt-1">{{ $q->question }}</p>
                        </div>

                        <div class="grid gap-2.5 sm:pl-11">
                            @foreach($quiz->optionOrder($q, $seed) as $position => $opt)
                                {{-- អក្សរ A-D បង្ហាញតាមទីតាំង; តម្លៃពិតនៅតែជា a/b/c/d --}}
                                <label class="flex items-center gap-3 p-3.5 rounded-xl ring-1 ring-slate-200 hover:ring-indigo-300 hover:bg-indigo-50/40 cursor-pointer transition
                                              has-[:checked]:ring-2 has-[:checked]:ring-indigo-600 has-[:checked]:bg-indigo-50">
                                    <input type="radio" name="answers[{{ $q->id }}]" value="{{ $opt }}" class="peer sr-only">
                                    <span class="w-7 h-7 rounded-full ring-1 ring-slate-300 text-xs font-bold uppercase text-slate-500 flex items-center justify-center shrink-0
                                                 peer-checked:bg-indigo-600 peer-checked:text-white peer-checked:ring-indigo-600 transition">{{ chr(97 + $position) }}</span>
                                    <span class="text-sm text-slate-800">{{ $q->{'option_' . $opt} }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach

                <div class="pt-2 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <p class="text-sm text-slate-500" x-show="answered < total">
                        {{ __('Questions left:') }} <span class="font-bold text-slate-800" x-text="total - answered"></span>
                    </p>
                    <p class="text-sm font-semibold text-emerald-600" x-show="answered === total" x-cloak>✓ {{ __('All questions answered') }}</p>
                    <button type="submit" class="w-full sm:w-auto px-8 py-3.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm rounded-xl shadow-sm transition disabled:opacity-50"
                            :disabled="answered < total">
                        {{ __('Submit Answers') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function quizTaker(total, secondsLeft) {
            return {
                total, answered: 0, remaining: secondsLeft, switches: 0, timeUp: false, leaving: false,
                start() {
                    // រាប់ចំនួនដងដែលសិស្សចាកចេញពី tab (ភាពស្មោះត្រង់)
                    document.addEventListener('visibilitychange', () => {
                        if (document.hidden && !this.leaving) this.switches++;
                    });
                    // ព្រមានមុនបិទ/ប្តូរទំព័រ
                    window.addEventListener('beforeunload', (e) => {
                        if (!this.leaving) { e.preventDefault(); e.returnValue = ''; }
                    });
                    if (this.remaining === null) return;
                    if (this.remaining <= 0) return this.autoSubmit();
                    const timer = setInterval(() => {
                        this.remaining--;
                        if (this.remaining <= 0) { clearInterval(timer); this.autoSubmit(); }
                    }, 1000);
                },
                count() {
                    this.answered = this.$root.querySelectorAll('input[type=radio]:checked').length;
                },
                clock() {
                    const s = Math.max(0, this.remaining);
                    return String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
                },
                // អស់ម៉ោង → បញ្ជូនដោយស្វ័យប្រវត្តិ (ទោះមិនទាន់ឆ្លើយគ្រប់)
                autoSubmit() {
                    this.timeUp = true;
                    this.leaving = true;
                    this.$refs.form.submit();
                },
            };
        }
    </script>
</x-app-layout>
