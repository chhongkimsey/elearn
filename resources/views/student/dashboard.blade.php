<x-app-layout>
    <x-slot name="title">{{ __('My Learning') }}</x-slot>
    <x-slot name="header">
        <h2>{{ __('My courses') }}</h2>
        <p class="text-sm text-slate-500 mt-0.5">{{ __('Keep growing your skills — your next milestone is just a lesson away!') }}</p>
    </x-slot>

    @php
        // ពណ៌ស្លាក category (ផ្ទៃស្រាល + អក្សរ)
        $tagTones = [
            'web-development'    => 'bg-indigo-50 text-indigo-700',
            'mobile-development' => 'bg-sky-50 text-sky-700',
            'network-security'   => 'bg-emerald-50 text-emerald-700',
            'database-design'    => 'bg-amber-50 text-amber-700',
            'cloud-devops'       => 'bg-violet-50 text-violet-700',
        ];
        $tag = fn ($course) => $tagTones[$course->category->slug ?? ''] ?? 'bg-slate-100 text-slate-600';

        // "8 hours left" / "35 min left" / "3 lessons left"
        $left = function ($course) {
            if ($course->progress >= 100) return __('Completed');
            if ($course->seconds_left >= 3600) {
                return trans_choice(':count hour left|:count hours left', $h = (int) round($course->seconds_left / 3600), ['count' => $h]);
            }
            if ($course->seconds_left > 0) return __(':count min left', ['count' => max(1, (int) ceil($course->seconds_left / 60))]);

            if ($course->lessons_total === 0) return __('No lessons yet');

            return trans_choice(':count lesson left|:count lessons left', $course->lessons_left, ['count' => $course->lessons_left]);
        };
        $learnUrl = fn ($course) => route('student.learn', array_filter(['course' => $course->slug, 'lesson' => $course->next_lesson_id]));
    @endphp

    <div class="px-4 sm:px-6 lg:px-8 pb-10 pt-2">
        <div class="space-y-6">

            {{-- ===== ស្ថិតិសង្ខេប ===== --}}
            @if($stats['enrolled'] > 0)
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach([
                        [__('Enrolled'), $stats['enrolled'], 'bg-indigo-50 text-indigo-600', 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253', null],
                        [__('In progress'), $stats['in_progress'], 'bg-amber-50 text-amber-600', 'M13 10V3L4 14h7v7l9-11h-7z', null],
                        [__('Completed'), $stats['completed'], 'bg-emerald-50 text-emerald-600', 'M5 13l4 4L19 7', null],
                        [__('Certificates'), $stats['certificates'], 'bg-sky-50 text-sky-600', 'M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z', route('certificates.index')],
                    ] as [$label, $value, $tone, $icon, $link])
                        <div class="relative flex items-center gap-4 bg-white rounded-2xl ring-1 ring-slate-200 p-4 {{ $link ? 'hover:ring-indigo-300 transition' : '' }}">
                            <span class="w-11 h-11 rounded-xl {{ $tone }} flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                            </span>
                            <span class="min-w-0">
                                <span class="block text-2xl font-extrabold text-slate-900 leading-none">{{ $value }}</span>
                                <span class="block text-xs text-slate-500 mt-1 truncate">{{ $label }}</span>
                            </span>
                            @if($link)<a href="{{ $link }}" class="absolute inset-0 rounded-2xl" aria-label="{{ $label }}"></a>@endif
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- ===== Continue watching (ឬ "ចាប់ផ្តើមរៀន" ពេលមិនទាន់មានវគ្គកំពុងរៀន) ===== --}}
            @php
                $featured = $continueWatching->isNotEmpty() ? $continueWatching : $upNext;
                $isResume = $continueWatching->isNotEmpty();
            @endphp
            @if($featured->isNotEmpty())
                <section class="bg-white rounded-3xl ring-1 ring-slate-200 p-5 sm:p-7" x-data>
                    <div class="flex items-center justify-between mb-5">
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">{{ $isResume ? __('Continue watching') : __('Ready to start') }}</h3>
                            @unless($isResume)
                                <p class="text-sm text-slate-500">{{ __('Pick a course and watch your first lesson.') }}</p>
                            @endunless
                        </div>
                        @if($featured->count() > 1)
                            <div class="flex gap-2">
                                <button type="button" @click="$refs.track.scrollBy({ left: -$refs.track.clientWidth, behavior: 'smooth' })"
                                        class="w-10 h-10 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center" aria-label="{{ __('Previous') }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                                </button>
                                <button type="button" @click="$refs.track.scrollBy({ left: $refs.track.clientWidth, behavior: 'smooth' })"
                                        class="w-10 h-10 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center" aria-label="{{ __('Next') }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                </button>
                            </div>
                        @endif
                    </div>

                    <div x-ref="track" class="flex gap-5 overflow-x-auto snap-x snap-mandatory scrollbar-none -mx-1 px-1">
                        @foreach($featured as $course)
                            <article class="snap-start shrink-0 w-full lg:w-[calc(50%-0.625rem)] flex flex-col sm:flex-row gap-5 p-4 rounded-2xl bg-slate-50 ring-1 ring-slate-100">
                                <a href="{{ $learnUrl($course) }}" class="group block sm:w-48 shrink-0 rounded-xl overflow-hidden">
                                    <x-course-thumb :course="$course" icon-size="w-10 h-10" />
                                </a>
                                <div class="flex-1 min-w-0 flex flex-col">
                                    <span class="self-start text-xs font-medium px-2.5 py-1 rounded-full {{ $tag($course) }}">{{ $course->category->name ?? __('General') }}</span>
                                    <a href="{{ $learnUrl($course) }}" class="mt-2 text-base sm:text-lg font-semibold text-slate-900 leading-snug line-clamp-2 hover:text-indigo-600">{{ $course->title }}</a>
                                    <div class="mt-auto pt-4 flex items-end gap-4">
                                        <div class="flex-1 min-w-0">
                                            @if($isResume)
                                                <p class="text-xs text-slate-500">{{ __('Progress') }}: <span class="font-semibold text-slate-800">{{ $course->progress }}%</span></p>
                                                <div class="mt-1.5 h-2 bg-slate-200 rounded-full overflow-hidden">
                                                    <div class="h-full bg-indigo-500 rounded-full" style="width: {{ $course->progress }}%"></div>
                                                </div>
                                            @else
                                                <p class="text-xs text-slate-500">{{ trans_choice(':count lesson|:count lessons', $course->lessons_total, ['count' => $course->lessons_total]) }} · {{ $left($course) }}</p>
                                            @endif
                                        </div>
                                        <a href="{{ $learnUrl($course) }}" class="shrink-0 px-5 py-2.5 rounded-full bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm transition">{{ $isResume ? __('Continue') : __('Start') }}</a>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- ===== Courses ===== --}}
            <section class="bg-white rounded-3xl ring-1 ring-slate-200 p-5 sm:p-7"
                     x-data="{
                        cat: 'all', q: '',
                        items: @js($enrolledCourses->map(fn ($c) => ['c' => $c->category->slug ?? 'none', 't' => mb_strtolower($c->title . ' ' . ($c->teacher->name ?? ''))])->values()),
                        match(c, t) { return (this.cat === 'all' || this.cat === c) && t.includes(this.q.trim().toLowerCase()) },
                        get none() { return this.items.length > 0 && ! this.items.some(i => this.match(i.c, i.t)) },
                     }">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <h3 class="text-lg font-bold text-slate-900">{{ __('Courses') }}</h3>
                    @if($enrolledCourses->isNotEmpty())
                        <div class="relative sm:w-64">
                            <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
                            <input type="search" x-model="q" placeholder="{{ __('Search') }}"
                                   class="w-full pl-10 rounded-full border-transparent bg-slate-100 text-sm focus:bg-white focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                    @endif
                </div>

                @if($enrolledCourses->isNotEmpty())
                    <!-- Category pills -->
                    <div class="mt-5 flex gap-2 overflow-x-auto scrollbar-none pb-1">
                        <button type="button" @click="cat = 'all'" :class="cat === 'all' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                                class="px-4 py-2 rounded-full text-sm font-medium whitespace-nowrap transition">{{ __('All courses') }}</button>
                        @foreach($categories as $category)
                            <button type="button" @click="cat = '{{ $category->slug }}'" :class="cat === '{{ $category->slug }}' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                                    class="px-4 py-2 rounded-full text-sm font-medium whitespace-nowrap transition">{{ $category->name }}</button>
                        @endforeach
                    </div>
                @endif

                <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 gap-5">
                    @forelse($enrolledCourses as $course)
                        @php
                            $started = $course->progress > 0;
                            $done = $course->progress >= 100;
                        @endphp
                        <article x-show="match(@js($course->category->slug ?? 'none'), @js(mb_strtolower($course->title . ' ' . ($course->teacher->name ?? ''))))"
                                 class="group flex flex-col p-3 rounded-2xl bg-slate-50 ring-1 ring-slate-100 hover:ring-indigo-200 hover:-translate-y-0.5 transition">
                            <a href="{{ $learnUrl($course) }}" class="block rounded-xl overflow-hidden">
                                <x-course-thumb :course="$course" icon-size="w-10 h-10">
                                    @if($done)
                                        <span class="absolute top-2 right-2 bg-emerald-500 text-white text-[11px] font-semibold px-2 py-0.5 rounded-full shadow-sm">✓ {{ __('Completed') }}</span>
                                    @endif
                                </x-course-thumb>
                            </a>
                            <div class="px-1 pt-3 flex-1 flex flex-col">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-medium px-2.5 py-1 rounded-full truncate {{ $tag($course) }}">{{ $course->category->name ?? __('General') }}</span>
                                    <span class="text-xs text-slate-500 shrink-0">{{ $left($course) }}</span>
                                </div>
                                <a href="{{ $learnUrl($course) }}" class="mt-2.5 font-semibold text-slate-900 leading-snug line-clamp-2 min-h-[2.75rem] hover:text-indigo-600">{{ $course->title }}</a>

                                <div class="mt-auto pt-4 flex items-end gap-3">
                                    <div class="flex-1 min-w-0">
                                        @if($started)
                                            <p class="text-xs text-slate-500">{{ __('Progress') }}: <span class="font-semibold text-slate-800">{{ $course->progress }}%</span></p>
                                            <div class="mt-1.5 h-1.5 bg-slate-200 rounded-full overflow-hidden">
                                                <div class="h-full rounded-full {{ $done ? 'bg-emerald-500' : 'bg-indigo-500' }}" style="width: {{ max($course->progress, 3) }}%"></div>
                                            </div>
                                        @else
                                            <p class="text-xs text-slate-500 pb-1">{{ __('Not started') }}</p>
                                        @endif
                                    </div>
                                    <a href="{{ $learnUrl($course) }}"
                                       class="shrink-0 px-4 py-2 rounded-full text-sm font-semibold transition {{ $done ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : ($started ? 'bg-indigo-600 text-white hover:bg-indigo-700 shadow-sm' : 'ring-1 ring-indigo-600 text-indigo-700 bg-white hover:bg-indigo-600 hover:text-white') }}">
                                        {{ $done ? __('Review') : ($started ? __('Continue') : __('Start')) }}
                                    </a>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="col-span-full text-center py-14">
                            <div class="w-14 h-14 mx-auto rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                                <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422A12.083 12.083 0 0118.82 17.5L12 21l-6.82-3.5a12.083 12.083 0 01.66-6.922L12 14z"/></svg>
                            </div>
                            <p class="mt-4 font-semibold text-slate-800">{{ __('You have not enrolled in any courses yet.') }}</p>
                            <p class="text-sm text-slate-500 mt-1">{{ __('Find a course you like and start learning today.') }}</p>
                            <a href="{{ route('courses.index') }}" class="mt-4 inline-block px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-full">{{ __('Browse Courses') }}</a>
                        </div>
                    @endforelse
                </div>

                <p x-show="none" x-cloak
                   class="py-10 text-center text-sm text-slate-400">{{ __('No courses found matching your criteria.') }}</p>
            </section>
        </div>
    </div>
</x-app-layout>
