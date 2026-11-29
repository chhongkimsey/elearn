{{-- មាតិកាទំព័រព័ត៌មានវគ្គ — ប្រើទាំងទំព័រសាធារណៈ និង Sidebar layout ($inApp) --}}
@php
    $inApp = $inApp ?? false;
    $user = auth()->user();
    $isOwner = $course->isOwnedBy($user);
    $rating = $course->reviews->avg('rating');
    $reviewCount = $course->reviews->count();
    $totalSeconds = (int) $course->sections->flatMap->lessons->sum('duration');
    $level = $course->level ?? 'beginner';
    $levelStyles = [
        'beginner'     => 'bg-emerald-400/15 text-emerald-200 ring-emerald-300/30',
        'intermediate' => 'bg-amber-400/15 text-amber-200 ring-amber-300/30',
        'advanced'     => 'bg-rose-400/15 text-rose-200 ring-rose-300/30',
    ];
    $formatDuration = fn (int $s) => $s >= 3600
        ? __(':count Hours', ['count' => rtrim(rtrim(number_format($s / 3600, 1), '0'), '.')])
        : __(':count Min', ['count' => max(1, (int) ceil($s / 60))]);
    $lessonIcons = [
        'video_link' => 'M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664zM21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'video_file' => 'M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664zM21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'pdf'        => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        'slide'      => 'M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2',
    ];
    $stars = fn ($value) => collect(range(1, 5))->map(fn ($i) => $i <= round($value ?? 0));

    $outcomes = $course->learningOutcomes();
    $quizCount = $course->quiz?->questions->count() ?? 0;
    $attachmentCount = $course->sections->flatMap->lessons->sum(fn ($l) => $l->attachments->count());

    // ប្រភេទធាតុក្នុងតារាងមាតិកា៖ [ស្លាក, ពណ៌ icon, ពណ៌ badge, icon path]
    $itemTypes = [
        'video_link' => [__('Video'), 'bg-indigo-50 text-indigo-600 group-hover:bg-indigo-600 group-hover:text-white', 'bg-indigo-50 text-indigo-700', $lessonIcons['video_link']],
        'video_file' => [__('Video'), 'bg-indigo-50 text-indigo-600 group-hover:bg-indigo-600 group-hover:text-white', 'bg-indigo-50 text-indigo-700', $lessonIcons['video_file']],
        'pdf'        => [__('PDF'),   'bg-rose-50 text-rose-600 group-hover:bg-rose-600 group-hover:text-white', 'bg-rose-50 text-rose-700', $lessonIcons['pdf']],
        'slide'      => [__('Slide'), 'bg-amber-50 text-amber-600 group-hover:bg-amber-500 group-hover:text-white', 'bg-amber-50 text-amber-700', $lessonIcons['slide']],
    ];
    $fileIcon = 'M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13';
    $quizIcon = 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4';
    $lockIcon = 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z';
@endphp

    <!-- ================= HEADER BANNER ================= -->
    <section class="relative overflow-hidden {{ $inApp ? 'rounded-3xl' : '' }} bg-gradient-to-br from-slate-900 via-indigo-950 to-indigo-900 text-white">
        <div class="absolute inset-0 bg-grid"></div>
        <div class="absolute -top-24 right-0 w-96 h-96 bg-violet-500/20 rounded-full blur-3xl"></div>

        <div class="relative {{ $inApp ? 'px-6 sm:px-10 py-10' : 'max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 lg:py-12' }}">
            <div class="lg:w-2/3 space-y-4">
                <!-- Breadcrumb -->
                <nav class="flex items-center gap-2 text-xs text-indigo-200">
                    <a href="{{ $inApp ? route('courses.index') : route('home') }}" class="hover:text-white">{{ __('Courses') }}</a>
                    <span>/</span>
                    <a href="{{ $inApp ? route('courses.index', ['category' => $course->category_id]) : route('home', ['category' => $course->category_id]) . '#courses' }}" class="hover:text-white">{{ $course->category->name ?? __('General') }}</a>
                </nav>

                @if($course->status !== 'published')
                    <span class="inline-block px-2.5 py-1 rounded-md bg-amber-400 text-amber-950 text-xs font-bold">{{ __('Draft — only you can see this page') }}</span>
                @endif

                <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight leading-tight">{{ $course->title }}</h1>

                @if($course->description)
                    <p class="text-indigo-100/90 text-base line-clamp-2 max-w-2xl">{{ trim(preg_split('/\R\s*\R/', $course->description)[0]) }}</p>
                @endif

                <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm">
                    <span class="flex items-center gap-1.5">
                        <span class="font-bold text-amber-300">{{ $rating ? number_format($rating, 1) : '—' }}</span>
                        <span class="flex text-amber-300">
                            @foreach($stars($rating) as $on)
                                <svg class="w-4 h-4 {{ $on ? '' : 'opacity-30' }}" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                            @endforeach
                        </span>
                        <span class="text-indigo-200">({{ trans_choice(':count review|:count reviews', $reviewCount, ['count' => $reviewCount]) }})</span>
                    </span>
                    <span class="text-indigo-200">{{ trans_choice(':count student|:count students', $course->students_count, ['count' => $course->students_count]) }}</span>
                    <span class="px-2 py-0.5 rounded-md ring-1 ring-inset text-xs font-semibold {{ $levelStyles[$level] }}">{{ __(ucfirst($level)) }}</span>
                </div>

                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-indigo-200">
                    <span>{{ trans_choice(':count lesson|:count lessons', $course->lessons_count, ['count' => $course->lessons_count]) }}</span>
                    @if($totalSeconds)<span>• {{ $formatDuration($totalSeconds) }}</span>@endif
                    @if($quizCount)<span>• {{ __('Final quiz') }}</span>@endif
                    <span>• {{ __('Certificate of completion') }}</span>
                    <span>• {{ __('Updated :date', ['date' => $course->updated_at->translatedFormat('M Y')]) }}</span>
                </div>

                <div class="flex items-center gap-3 pt-1">
                    <x-avatar :user="$course->teacher" size="w-9 h-9 text-xs" />
                    <div class="text-sm">
                        <p class="text-indigo-200 text-xs">{{ __('Instructor') }}</p>
                        <p class="font-semibold">{{ $course->teacher->name ?? __('Unknown instructor') }}</p>
                    </div>
                </div>

                <!-- ប៊ូតុងចាប់ផ្តើម (លេចធ្លោនៅខាងលើ ជាពិសេសលើទូរស័ព្ទ) -->
                <div class="flex flex-wrap gap-3 pt-3">
                    @if($canAccess)
                        <a href="{{ route('student.learn', $course->slug) }}" class="inline-flex items-center gap-2 px-6 py-3 bg-white text-indigo-700 hover:bg-indigo-50 font-bold text-sm rounded-xl shadow-lg transition">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M6.3 2.84A1.5 1.5 0 004 4.11v11.78a1.5 1.5 0 002.3 1.27l9.344-5.891a1.5 1.5 0 000-2.538L6.3 2.841z"/></svg>
                            {{ $isOwner && ! $isEnrolled ? __('Preview as Student') : ($isEnrolled ? __('Continue Learning') : __('Start Learning')) }}
                        </a>
                    @elseif($user)
                        <form action="{{ route('courses.enroll', $course->id) }}" method="POST">
                            @csrf
                            <button class="inline-flex items-center gap-2 px-6 py-3 bg-white text-indigo-700 hover:bg-indigo-50 font-bold text-sm rounded-xl shadow-lg transition">{{ __('Enroll Now') }} — {{ __('Free') }}</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex items-center gap-2 px-6 py-3 bg-white text-indigo-700 hover:bg-indigo-50 font-bold text-sm rounded-xl shadow-lg transition">{{ __('Log in to Enroll') }}</a>
                    @endif
                    <a href="#curriculum" class="inline-flex items-center gap-2 px-5 py-3 ring-1 ring-white/30 hover:bg-white/10 font-semibold text-sm rounded-xl transition">{{ __('View Curriculum') }}</a>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= BODY ================= -->
    <div class="{{ $inApp ? 'pt-8' : 'max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 flex-1 w-full' }}">
        {{-- ក្នុង Sidebar layout សារ flash បង្ហាញដោយ layout រួចហើយ --}}
        @if(! $inApp && (session('success') || session('error')))
            <div class="mb-6 p-4 rounded-xl text-sm font-medium ring-1 lg:w-2/3 {{ session('error') ? 'bg-rose-50 text-rose-700 ring-rose-200' : 'bg-emerald-50 text-emerald-700 ring-emerald-200' }}">
                {{ session('error') ?? session('success') }}
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">

            <!-- Right column (sticky enroll card) — មកមុនលើទូរស័ព្ទ -->
            <aside class="w-full max-w-md mx-auto lg:max-w-none lg:col-start-3 lg:row-start-1 lg:-mt-48 relative z-10">
                <div class="bg-white rounded-2xl ring-1 ring-slate-200 shadow-xl shadow-slate-300/40 overflow-hidden lg:sticky lg:top-24">
                    <x-course-thumb :course="$course" icon-size="w-16 h-16" />

                    <div class="p-6 space-y-5">
                        <div class="flex items-baseline gap-2">
                            <span class="text-3xl font-extrabold text-slate-900">{{ __('Free') }}</span>
                            <span class="text-sm text-slate-500">{{ __('Full access') }}</span>
                        </div>

                        @auth
                            @if($isOwner)
                                <div class="space-y-2">
                                    <a href="{{ route('teacher.courses.edit', $course->id) }}" class="block w-full text-center py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-xl shadow-sm transition">{{ __('Manage Course') }}</a>
                                    <a href="{{ route('student.learn', $course->slug) }}" class="block w-full text-center py-3 bg-white ring-1 ring-slate-300 hover:bg-slate-50 text-slate-700 font-semibold rounded-xl transition">{{ __('Preview as Student') }}</a>
                                </div>
                            @elseif($isEnrolled)
                                <a href="{{ route('student.learn', $course->slug) }}" class="block w-full text-center py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-xl shadow-sm transition">{{ __('Continue Learning') }} →</a>
                            @else
                                <form action="{{ route('courses.enroll', $course->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-xl shadow-sm transition">{{ __('Enroll Now') }}</button>
                                </form>
                            @endif
                        @else
                            <a href="{{ route('login') }}" class="block w-full text-center py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-xl shadow-sm transition">{{ __('Log in to Enroll') }}</a>
                            <p class="text-center text-xs text-slate-500">{{ __('No account?') }} <a href="{{ route('register') }}" class="font-semibold text-indigo-600 hover:underline">{{ __('Sign up free') }}</a></p>
                        @endauth

                        <div class="pt-4 border-t border-slate-100 space-y-3">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('This course includes') }}</p>
                            <ul class="space-y-2.5 text-sm text-slate-600">
                                @foreach([
                                    ['M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253', trans_choice(':count lesson|:count lessons', $course->lessons_count, ['count' => $course->lessons_count])],
                                    ['M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', $totalSeconds ? $formatDuration($totalSeconds) . ' ' . __('of content') : __('Self-paced')],
                                    ['M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z', __('Live lesson discussions')],
                                    ['M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z', __('Certificate of completion')],
                                    ['M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z', __('Access on mobile and desktop')],
                                ] as [$icon, $text])
                                    <li class="flex items-center gap-3">
                                        <svg class="w-5 h-5 text-indigo-500 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                                        {{ $text }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            </aside>

            <!-- Left 2 columns -->
            <div class="lg:col-span-2 lg:row-start-1 space-y-8">

                <!-- What you'll learn -->
                @if(count($outcomes))
                    <section class="bg-white p-6 rounded-2xl ring-1 ring-slate-200">
                        <h2 class="text-lg font-bold text-slate-900 mb-4">{{ __("What you'll learn") }}</h2>
                        <ul class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3">
                            @foreach($outcomes as $point)
                                <li class="flex items-start gap-3 text-sm text-slate-700">
                                    <span class="mt-0.5 w-5 h-5 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    </span>
                                    {{ $point }}
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <!-- Curriculum -->
                <section id="curriculum" class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden scroll-mt-24">
                    <div class="p-6 pb-4 flex flex-wrap items-end justify-between gap-2">
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">{{ __('Course Curriculum') }}</h2>
                            <p class="text-xs text-slate-500 mt-0.5">
                                {{ $canAccess ? __('Click any lesson, file or quiz to open it.') : __('Enroll to unlock all lessons, files and the quiz.') }}
                            </p>
                        </div>
                        <p class="text-xs font-semibold text-indigo-700 bg-indigo-50 px-3 py-1 rounded-full">
                            {{ trans_choice(':count section|:count sections', $course->sections->count(), ['count' => $course->sections->count()]) }}
                            • {{ trans_choice(':count lesson|:count lessons', $course->lessons_count, ['count' => $course->lessons_count]) }}
                            @if($attachmentCount) • {{ trans_choice(':count file|:count files', $attachmentCount, ['count' => $attachmentCount]) }} @endif
                            @if($totalSeconds) • {{ $formatDuration($totalSeconds) }} @endif
                        </p>
                    </div>

                    <div class="border-t border-slate-200 divide-y divide-slate-200">
                        @forelse($course->sections as $section)
                            @php $sectionSeconds = (int) $section->lessons->sum('duration'); @endphp
                            <div x-data="{ open: {{ $loop->first ? 'true' : 'false' }} }">
                                <button @click="open = !open" type="button" class="w-full flex items-center justify-between gap-3 px-6 py-4 bg-slate-50 hover:bg-slate-100 text-left transition">
                                    <span class="flex items-center gap-3 min-w-0">
                                        <svg class="w-4 h-4 text-slate-500 shrink-0 transition-transform" :class="open && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                        <span class="font-semibold text-sm text-slate-800 truncate">{{ $section->title }}</span>
                                    </span>
                                    <span class="text-xs text-slate-500 shrink-0">
                                        {{ trans_choice(':count lesson|:count lessons', $section->lessons->count(), ['count' => $section->lessons->count()]) }}
                                        @if($sectionSeconds) • {{ $formatDuration($sectionSeconds) }} @endif
                                    </span>
                                </button>

                                <ul x-show="open" x-transition.opacity class="divide-y divide-slate-100">
                                    @foreach($section->lessons as $lesson)
                                        @php
                                            [$typeLabel, $iconTone, $badgeTone, $iconPath] = $itemTypes[$lesson->content_type] ?? $itemTypes['video_link'];
                                            $meta = $lesson->duration ? $typeLabel . ' • ' . $formatDuration((int) $lesson->duration) : $typeLabel;
                                            $href = $canAccess ? route('student.learn', ['course' => $course->slug, 'lesson' => $lesson->id]) : null;
                                            $tag = $href ? 'a' : 'div';
                                        @endphp
                                        <li>
                                            <{{ $tag }} @if($href) href="{{ $href }}" @endif class="group px-6 py-3.5 flex items-center justify-between gap-3 transition {{ $href ? 'hover:bg-slate-50' : 'cursor-default' }}">
                                                <span class="flex items-center gap-3.5 min-w-0">
                                                    <span class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 transition {{ $href ? $iconTone : 'bg-slate-100 text-slate-400' }}">
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPath }}"/></svg>
                                                    </span>
                                                    <span class="min-w-0">
                                                        <span class="block text-sm font-semibold text-slate-800 truncate {{ $href ? 'group-hover:text-indigo-600' : '' }}">{{ $lesson->title }}</span>
                                                        @if($lesson->description)
                                                            <span class="block text-xs text-slate-400 truncate">{{ $lesson->description }}</span>
                                                        @endif
                                                    </span>
                                                </span>
                                                <span class="flex items-center gap-2 shrink-0">
                                                    <span class="hidden sm:inline text-xs font-medium px-2.5 py-1 rounded-md {{ $badgeTone }}">{{ $meta }}</span>
                                                    @unless($href)
                                                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $lockIcon }}"/></svg>
                                                    @endunless
                                                </span>
                                            </{{ $tag }}>

                                            {{-- ឯកសារភ្ជាប់របស់មេរៀន (ទាញយកផ្ទាល់) --}}
                                            @foreach($lesson->attachments as $att)
                                                @php
                                                    $attHref = $canAccess ? route('lessons.attachments.download', $att->id) : null;
                                                    $attTag = $attHref ? 'a' : 'div';
                                                @endphp
                                                <{{ $attTag }} @if($attHref) href="{{ $attHref }}" @endif class="group pl-[4.75rem] pr-6 py-2.5 flex items-center justify-between gap-3 transition {{ $attHref ? 'hover:bg-slate-50' : '' }}">
                                                    <span class="flex items-center gap-3 min-w-0">
                                                        <span class="w-7 h-7 rounded-md flex items-center justify-center shrink-0 transition {{ $attHref ? 'bg-slate-100 text-slate-600 group-hover:bg-slate-700 group-hover:text-white' : 'bg-slate-100 text-slate-400' }}">
                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $fileIcon }}"/></svg>
                                                        </span>
                                                        <span class="text-sm text-slate-600 truncate {{ $attHref ? 'group-hover:text-indigo-600' : '' }}">{{ $att->name }}</span>
                                                    </span>
                                                    <span class="flex items-center gap-2 shrink-0">
                                                        <span class="hidden sm:inline text-xs font-medium px-2.5 py-1 rounded-md bg-slate-100 text-slate-600">{{ strtoupper($att->file_type) }} • {{ $att->formatted_size }}</span>
                                                        @if($attHref)
                                                            <svg class="w-4 h-4 text-slate-400 group-hover:text-indigo-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                                        @else
                                                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $lockIcon }}"/></svg>
                                                        @endif
                                                    </span>
                                                </{{ $attTag }}>
                                            @endforeach
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @empty
                            <p class="px-6 py-8 text-sm text-slate-400 text-center">{{ __('No syllabus available yet.') }}</p>
                        @endforelse

                        {{-- តេស្តចុងក្រោយ --}}
                        @if($quizCount)
                            @php
                                $quizHref = $canAccess ? route('student.quiz.show', $course->slug) : null;
                                $quizTag = $quizHref ? 'a' : 'div';
                            @endphp
                            <{{ $quizTag }} @if($quizHref) href="{{ $quizHref }}" @endif class="group px-6 py-4 flex items-center justify-between gap-3 bg-emerald-50/40 transition {{ $quizHref ? 'hover:bg-emerald-50' : '' }}">
                                <span class="flex items-center gap-3.5 min-w-0">
                                    <span class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 transition {{ $quizHref ? 'bg-emerald-100 text-emerald-600 group-hover:bg-emerald-600 group-hover:text-white' : 'bg-slate-100 text-slate-400' }}">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $quizIcon }}"/></svg>
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block text-sm font-semibold text-slate-800 {{ $quizHref ? 'group-hover:text-emerald-700' : '' }}">{{ $course->quiz->title ?? __('Final Quiz & Assessment') }}</span>
                                        <span class="block text-xs text-slate-500">{{ __('Pass the final quiz and download your certificate.') }}</span>
                                    </span>
                                </span>
                                <span class="flex items-center gap-2 shrink-0">
                                    <span class="hidden sm:inline text-xs font-medium px-2.5 py-1 rounded-md bg-emerald-100 text-emerald-700">{{ trans_choice(':count question|:count questions', $quizCount, ['count' => $quizCount]) }}</span>
                                    @unless($quizHref)
                                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $lockIcon }}"/></svg>
                                    @endunless
                                </span>
                            </{{ $quizTag }}>
                        @endif
                    </div>
                </section>

                <!-- About -->
                <section class="bg-white p-6 rounded-2xl ring-1 ring-slate-200">
                    <h2 class="text-lg font-bold text-slate-900 mb-3">{{ __('About This Course') }}</h2>
                    <div x-data="{ more: false }">
                        <p class="text-slate-600 leading-relaxed whitespace-pre-line" :class="more ? '' : 'line-clamp-6'">{{ $course->description ?: __('No description provided for this course.') }}</p>
                        @if(strlen($course->description ?? '') > 400)
                            <button @click="more = !more" class="mt-2 text-sm font-semibold text-indigo-600 hover:underline" x-text="more ? @js(__('Show less')) : @js(__('Show more'))"></button>
                        @endif
                    </div>
                </section>

                <!-- Instructor -->
                <section class="bg-white p-6 rounded-2xl ring-1 ring-slate-200">
                    <h2 class="text-lg font-bold text-slate-900 mb-4">{{ __('Your Instructor') }}</h2>
                    <div class="flex items-center gap-4">
                        <x-avatar :user="$course->teacher" size="w-14 h-14 text-lg" />
                        <div class="flex-1">
                            <p class="font-bold text-slate-900">{{ $course->teacher->name ?? __('Unknown instructor') }}</p>
                            <p class="text-sm text-slate-500">{{ $course->category->name ?? __('General') }} {{ __('Instructor') }}</p>
                        </div>
                        {{-- ផ្ញើសារទៅគ្រូ (តែអ្នកដែលបានចុះឈ្មោះ ឬ Admin) --}}
                        @if($user && $course->teacher && ! $isOwner && $user->canChatWith($course->teacher))
                            <a href="{{ route('chat.with', $course->teacher) }}" class="shrink-0 inline-flex items-center gap-2 px-4 py-2 rounded-xl ring-1 ring-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                                {{ __('Message instructor') }}
                            </a>
                        @endif
                    </div>
                </section>

                <!-- Reviews -->
                <section class="bg-white p-6 rounded-2xl ring-1 ring-slate-200 space-y-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-lg font-bold text-slate-900">{{ __('Student Reviews') }}</h2>
                        <div class="flex items-center gap-2">
                            <span class="text-2xl font-extrabold text-slate-900">{{ $rating ? number_format($rating, 1) : '—' }}</span>
                            <div>
                                <div class="flex text-amber-400">
                                    @foreach($stars($rating) as $on)
                                        <svg class="w-4 h-4 {{ $on ? '' : 'text-slate-200' }}" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    @endforeach
                                </div>
                                <p class="text-xs text-slate-500">{{ trans_choice(':count review|:count reviews', $reviewCount, ['count' => $reviewCount]) }}</p>
                            </div>
                        </div>
                    </div>

                    @if($user && $isEnrolled && ! $isOwner)
                        <!-- Review form ជាមួយការជ្រើសផ្កាយ -->
                        <form action="{{ route('courses.reviews.store', $course->id) }}" method="POST"
                              x-data="{ rating: 5, hover: 0 }" class="p-4 rounded-xl bg-slate-50 ring-1 ring-slate-200 space-y-3">
                            @csrf
                            <p class="text-sm font-semibold text-slate-700">{{ __('Rate this course') }}</p>
                            <input type="hidden" name="rating" :value="rating">
                            <div class="flex gap-1" @mouseleave="hover = 0">
                                @for($i = 1; $i <= 5; $i++)
                                    <button type="button" @click="rating = {{ $i }}" @mouseenter="hover = {{ $i }}" aria-label="{{ $i }}"
                                            class="transition" :class="(hover || rating) >= {{ $i }} ? 'text-amber-400' : 'text-slate-300'">
                                        <svg class="w-7 h-7" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    </button>
                                @endfor
                            </div>
                            <textarea name="comment" rows="3" placeholder="{{ __('Share what you liked and what could be better...') }}"
                                      class="w-full text-sm rounded-xl border-slate-300 focus:ring-indigo-500 focus:border-indigo-500"></textarea>
                            <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-lg text-sm shadow-sm transition">{{ __('Submit Review') }}</button>
                        </form>
                    @endif

                    <div class="divide-y divide-slate-100">
                        @forelse($course->reviews->sortByDesc('created_at') as $review)
                            <div class="py-4 flex gap-3">
                                <x-avatar :user="$review->user" size="w-9 h-9 text-xs" tone="bg-slate-200 text-slate-600" />
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                        <span class="text-sm font-semibold text-slate-900">{{ $review->user->name ?? __('Student') }}</span>
                                        <span class="flex text-amber-400">
                                            @for($i = 1; $i <= 5; $i++)
                                                <svg class="w-3.5 h-3.5 {{ $i <= $review->rating ? '' : 'text-slate-200' }}" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                            @endfor
                                        </span>
                                        <span class="text-xs text-slate-400">{{ $review->created_at->diffForHumans() }}</span>
                                    </div>
                                    @if($review->comment)
                                        <p class="mt-1 text-sm text-slate-600 leading-relaxed">{{ $review->comment }}</p>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-slate-400 py-2">{{ __('No reviews yet for this course. Be the first to share your thoughts!') }}</p>
                        @endforelse
                    </div>
                </section>
            </div>
        </div>
    </div>
