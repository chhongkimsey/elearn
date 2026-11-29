<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $currentLesson->title ?? $course->title }} | Classroom</title>
    @include('partials.head')
</head>
<body x-data="{ side: false }" class="font-sans antialiased bg-slate-50 text-slate-800 flex flex-col h-screen overflow-hidden">

    <!-- Top Navbar -->
    <header class="bg-white h-16 px-4 sm:px-5 flex items-center justify-between gap-3 border-b border-slate-200 shrink-0">
        <div class="flex items-center gap-3 sm:gap-4 min-w-0">
            <!-- ប៊ូតុងបើកបញ្ជីមេរៀន (ទូរស័ព្ទ) -->
            <button @click="side = !side" type="button" class="md:hidden w-9 h-9 flex items-center justify-center rounded-xl text-slate-600 hover:bg-slate-100" aria-label="{{ __('Lessons') }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <a href="{{ route('student.dashboard') }}" class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full ring-1 ring-slate-200 text-xs font-semibold text-slate-600 hover:text-indigo-700 hover:ring-indigo-300 transition">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                <span class="hidden sm:inline">{{ __('Exit Class') }}</span>
            </a>
            <!-- ឡូហ្គោ + ឈ្មោះវគ្គ -->
            <img src="{{ asset('images/logo-icon.png') }}" alt="eLearn" class="hidden sm:block h-11 w-auto shrink-0">
            <span class="font-bold text-sm sm:text-base text-slate-900 truncate max-w-md">{{ $course->title }}</span>
        </div>

        <div class="flex items-center gap-2 sm:gap-4 shrink-0">
            <!-- Bilingual Switcher (EN / KH) -->
            <div class="hidden sm:flex items-center bg-white rounded-full p-0.5 ring-1 ring-slate-200 text-[11px] font-bold">
                <a href="{{ route('lang.switch', 'en') }}"
                   class="px-2.5 py-1 rounded-full transition {{ app()->getLocale() === 'en' ? 'bg-indigo-600 text-white' : 'text-slate-500 hover:text-slate-800' }}">
                    EN
                </a>
                <a href="{{ route('lang.switch', 'km') }}"
                   class="px-2.5 py-1 rounded-full transition {{ app()->getLocale() === 'km' ? 'bg-indigo-600 text-white' : 'text-slate-500 hover:text-slate-800' }}">
                    ខ្មែរ
                </a>
            </div>

            <!-- Progress Bar (លាក់ក្នុង Preview) -->
            @unless($isPreview)
            <div class="hidden sm:flex items-center gap-2.5 text-xs">
                <span class="text-slate-500 font-medium">{{ __('Progress') }}</span>
                <div class="w-32 bg-slate-100 rounded-full h-2 overflow-hidden">
                    <div class="bg-indigo-600 h-2 rounded-full transition-all duration-300" style="width: {{ $progress }}%"></div>
                </div>
                <span class="font-bold text-indigo-700">{{ $progress }}%</span>
            </div>
            @endunless

            <!-- Course Notifications Dropdown -->
            @php
                $unreadNotifications = auth()->user()->unreadNotifications;
            @endphp
            <div class="relative" x-data="{ openNotif: false }">
                <button @click="openNotif = !openNotif" type="button"
                        title="{{ __('Course Notifications') }}"
                        class="relative w-9 h-9 flex items-center justify-center text-slate-600 hover:text-slate-900 bg-white ring-1 ring-slate-200 rounded-full transition focus:outline-none">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    @if($unreadNotifications->count() > 0)
                        <span id="notif-badge" class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 flex items-center justify-center text-[10px] font-extrabold bg-red-500 text-white rounded-full shadow">
                            {{ $unreadNotifications->count() }}
                        </span>
                    @endif
                </button>

                <div x-show="openNotif"
                     @click.away="openNotif = false"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-cloak
                     class="absolute right-0 mt-2 w-80 sm:w-96 bg-white text-gray-800 rounded-2xl shadow-xl border border-gray-200 overflow-hidden z-50">
                    <div class="px-4 py-3 bg-slate-50 border-b border-gray-200 flex items-center justify-between">
                        <div>
                            <h3 class="text-xs font-extrabold text-gray-900 uppercase tracking-wider">{{ __('Course Notifications') }}</h3>
                            <p class="text-[10px] text-gray-500">{{ __('Lesson discussions, quiz & course updates') }}</p>
                        </div>
                        @if($unreadNotifications->count() > 0)
                            <form action="{{ route('notifications.readAll') }}" method="POST">
                                @csrf
                                <button type="submit" class="text-[11px] text-indigo-600 hover:text-indigo-800 hover:underline font-bold">
                                    {{ __('Mark all read') }}
                                </button>
                            </form>
                        @endif
                    </div>

                    <div id="notif-list" class="max-h-80 overflow-y-auto divide-y divide-gray-100">
                        @forelse($unreadNotifications as $notif)
                            @php
                                $type = $notif->data['type'] ?? 'comment';
                                $icon = match($type) {
                                    'quiz'   => '📝',
                                    'quiz_result' => '📊',
                                    'lesson' => '📚',
                                    'course' => '🚀',
                                    'enroll' => '👋',
                                    'review' => '🕑',
                                    default  => '💬',
                                };
                            @endphp
                            <a href="{{ $notif->data['url'] ?? '#' }}" class="flex items-start gap-3 px-4 py-3 hover:bg-indigo-50/60 transition">
                                <span class="w-8 h-8 rounded-full bg-indigo-50 text-indigo-600 flex items-center justify-center text-sm shrink-0 mt-0.5">
                                    {{ $icon }}
                                </span>
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-semibold text-gray-800 leading-snug">
                                        {{ $notif->data['message'] ?? __('New course activity') }}
                                    </p>
                                    <p class="text-[10px] text-gray-400 mt-1 flex items-center gap-1.5">
                                        <span>{{ $notif->created_at->diffForHumans() }}</span>
                                        <span>•</span>
                                        <span class="text-indigo-600 font-medium capitalize">{{ $type }}</span>
                                    </p>
                                </div>
                            </a>
                        @empty
                            <div class="px-6 py-8 text-center space-y-1.5">
                                <div class="text-2xl">🔕</div>
                                <p class="text-xs font-bold text-gray-700">{{ __('No new course notifications') }}</p>
                                <p class="text-[11px] text-gray-400 leading-relaxed">
                                    {{ __('Updates on lesson comments, replies, and quiz results will appear here.') }}
                                </p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Get Certificate Button (Locked until 100% Lessons + Quiz Passed) — លាក់ក្នុង Preview -->
            @if($isPreview)
            @elseif($canDownloadCertificate)
                <a href="{{ route('student.certificate.download', $course->slug) }}" 
                   class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-full shadow-sm transition">
                    🎓<span class="hidden sm:inline"> {{ __('Get Certificate') }}</span>
                </a>
            @else
                <span title="{{ __('Complete all lessons and pass the Final Quiz to unlock') }}"
                      class="px-3.5 py-2 bg-slate-100 text-slate-400 font-semibold text-xs rounded-full cursor-not-allowed select-none">
                    🔒<span class="hidden sm:inline"> {{ __('Get Certificate') }}</span>
                </span>
            @endif
        </div>
    </header>

    @if($isPreview)
        <!-- ផ្ទាំង Preview mode -->
        <div class="bg-amber-400 text-amber-950 text-xs sm:text-sm font-semibold px-4 py-2 flex items-center justify-center gap-2 shrink-0">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
            <span>{{ __('Preview mode — progress is not saved') }}</span>
            @if($course->isOwnedBy(auth()->user()))
                <a href="{{ route('teacher.courses.edit', $course->id) }}" class="underline hover:no-underline ml-1">{{ __('Back to editing') }}</a>
            @endif
        </div>
    @endif

    <!-- Main Body: Left Sidebar (W3Schools Style) + Right Content -->
    <div class="flex flex-1 overflow-hidden relative">
        <!-- ផ្ទៃងងឹតពីក្រោយ drawer (ទូរស័ព្ទ) -->
        <div x-show="side" x-cloak x-transition.opacity @click="side = false" class="md:hidden absolute inset-0 bg-slate-900/40 z-20"></div>

        @php
            $allLessons = $course->sections->flatMap->lessons->values();
            $currentIndex = $allLessons->search(fn($item) => isset($currentLesson) && $item->id === $currentLesson->id);
            $prevLesson = ($currentIndex !== false && $currentIndex > 0) ? $allLessons->get($currentIndex - 1) : null;
            $nextLesson = ($currentIndex !== false) ? $allLessons->get($currentIndex + 1) : null;
            $allLessonsCompleted = $allLessons->count() > 0 && count($completedLessonIds ?? []) >= $allLessons->count();
        @endphp

        <!-- LEFT SIDEBAR: Course Curriculum & Examples List -->
        <aside :class="side ? 'translate-x-0' : '-translate-x-full'"
               class="absolute md:static inset-y-0 left-0 z-30 w-72 bg-slate-100 border-r border-slate-200 overflow-y-auto shrink-0 flex flex-col justify-between transform md:transform-none -translate-x-full transition-transform duration-200">
            <div class="p-4 space-y-5">
                <!-- Course Tutorial Header + Metadata -->
                <div class="pb-3 border-b border-gray-200">
                    <h2 class="font-extrabold text-sm text-gray-900 uppercase tracking-wider">{{ __('Course Tutorial') }}</h2>
                    <p class="text-[11px] text-gray-500 mt-1">
                        {{ trans_choice(':count lesson|:count lessons', $allLessons->count(), ['count' => $allLessons->count()]) }}
                        @if($hasQuiz)
                            • {{ __('Final quiz') }}
                        @endif
                    </p>
                </div>

                @foreach($course->sections as $section)
                    <div>
                        <h3 class="px-2 py-1 text-[11px] font-bold text-gray-500 uppercase tracking-wider">
                            {{ $section->title }}
                        </h3>
                        <ul class="mt-1.5 space-y-1">
                            @foreach($section->lessons as $lesson)
                                @php
                                    $isActive = isset($currentLesson) && $currentLesson->id === $lesson->id;
                                    $isCompleted = in_array($lesson->id, $completedLessonIds ?? []);
                                    $isLocked = ! ($unlocked[$lesson->id] ?? true);
                                    $hasLessonQuiz = ($lesson->quiz?->questions_count ?? 0) > 0;
                                @endphp
                                <li>
                                    {{-- មេរៀនចាក់សោ៖ មិនអាចចុចបាន (ត្រូវជាប់ Quiz មេរៀនមុន) --}}
                                    <a @if($isLocked) aria-disabled="true" title="{{ __('Pass the lesson quiz to unlock the next lessons.') }}" @else href="{{ route('student.learn', ['course' => $course->slug, 'lesson' => $lesson->id]) }}" @endif
                                       class="flex items-center justify-between px-3 py-2 text-xs rounded-lg transition {{ $isActive ? 'bg-indigo-600 text-white font-bold shadow-sm' : ($isLocked ? 'text-gray-400 cursor-not-allowed' : 'text-gray-700 hover:bg-gray-200') }}">
                                        <span class="flex items-center gap-2 min-w-0 pr-2">
                                            {{-- Icon តាមប្រភេទមេរៀន --}}
                                            <svg class="w-4 h-4 shrink-0 {{ $isActive ? 'text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                @if(in_array($lesson->content_type, ['video_link', 'video_file']))
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664zM21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                @elseif($lesson->content_type === 'slide')
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7"/>
                                                @else
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                @endif
                                            </svg>
                                            <span class="truncate">{{ $lesson->title }}</span>
                                            @if($lesson->attachments->isNotEmpty())
                                                <span class="shrink-0 text-[10px] {{ $isActive ? 'text-emerald-100' : 'text-slate-400' }}" title="{{ __('Files') }}">📎{{ $lesson->attachments->count() }}</span>
                                            @endif
                                        </span>
                                        <span class="flex items-center gap-1.5 shrink-0">
                                            @if($hasLessonQuiz)
                                                <span class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase {{ $isActive ? 'bg-white/20 text-white' : 'bg-indigo-50 text-indigo-600' }}">{{ __('Quiz') }}</span>
                                            @endif
                                            @if($isLocked)
                                                <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                            @elseif($isCompleted)
                                                <span class="{{ $isActive ? 'text-white' : 'text-emerald-600' }} font-bold">✓</span>
                                            @endif
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>

            <!-- Bottom Section of Sidebar: Final Exam / Quiz -->
            @if($hasQuiz)
                <div class="p-4 border-t border-gray-200 bg-gray-50">
                    <div class="flex items-center justify-between mb-2">
                        <p class="text-[11px] font-bold text-gray-500 uppercase">{{ __('Course Assessment') }}</p>
                        @if($hasPassedQuiz)
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">{{ __('Passed') }}</span>
                        @endif
                    </div>
                    <a href="{{ route('student.quiz.show', $course->slug) }}"
                       class="flex items-center justify-center gap-2 w-full py-2.5 px-3 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg shadow-sm transition">
                        <span>📝</span> {{ $hasPassedQuiz ? __('Retake Final Quiz') : __('Take Final Quiz') }} ({{ trans_choice(':count question|:count questions', $course->quiz->questions->count(), ['count' => $course->quiz->questions->count()]) }})
                    </a>
                </div>
            @endif
        </aside>

        <!-- MAIN CONTENT AREA -->
        <main class="flex-1 overflow-y-auto bg-white p-4 sm:p-6 lg:p-10">
            <div class="max-w-4xl mx-auto space-y-5">

                @if(isset($currentLesson) && $currentLesson)
                    <!-- Aligned Header: Lesson Title + Previous/Next Controls -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-2 border-b border-gray-100">
                        <h1 class="text-2xl font-extrabold text-gray-900">{{ $currentLesson->title }}</h1>

                        <div class="flex items-center gap-2 shrink-0">
                            @if($prevLesson)
                                <a href="{{ route('student.learn', ['course' => $course->slug, 'lesson' => $prevLesson->id]) }}"
                                   class="px-3.5 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-lg transition">
                                    ❮ {{ __('Previous') }}
                                </a>
                            @endif

                            @if($nextLesson && ! ($unlocked[$nextLesson->id] ?? true))
                                <span class="px-3.5 py-2 bg-slate-100 text-slate-400 text-xs font-bold rounded-lg cursor-not-allowed inline-flex items-center gap-1.5"
                                      title="{{ __('Pass the lesson quiz to unlock the next lessons.') }}">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                    {{ __('Next Lesson') }}
                                </span>
                            @elseif($nextLesson)
                                <a href="{{ route('student.learn', ['course' => $course->slug, 'lesson' => $nextLesson->id]) }}"
                                   class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg transition">
                                    {{ __('Next Lesson') }} ❯
                                </a>
                            @elseif($hasQuiz && $allLessonsCompleted && !$hasPassedQuiz)
                                <a href="{{ route('student.quiz.show', $course->slug) }}"
                                   class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg transition">
                                    {{ __('Proceed to Quiz') }} ❯
                                </a>
                            @endif
                        </div>
                    </div>

                    <!-- Video / Document Player -->
                    @php
                        $isVideo = in_array($currentLesson->content_type, ['video_link', 'video_file']);
                        $fileUrl = $isVideo ? null : route('lessons.file', $currentLesson->id);
                        $fileExt = strtolower(pathinfo($currentLesson->content_url, PATHINFO_EXTENSION));
                        // Browser បង្ហាញបានតែ PDF — PPT/PPTX ត្រូវទាញយក
                        $canPreview = $fileExt === 'pdf';
                    @endphp

                    @if($isVideo)
                        <div class="w-full bg-slate-900 rounded-2xl overflow-hidden shadow-md aspect-video ring-1 ring-slate-200">
                            @if($currentLesson->content_type === 'video_link')
                                @php
                                    preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $currentLesson->content_url, $matches);
                                    $youtubeId = $matches[1] ?? null;
                                @endphp
                                @if($youtubeId)
                                    <iframe class="w-full h-full" src="https://www.youtube.com/embed/{{ $youtubeId }}" frameborder="0" allowfullscreen></iframe>
                                @else
                                    <div class="flex items-center justify-center h-full text-white text-sm">{{ __('Invalid video URL') }}</div>
                                @endif
                            @else
                                <video controls class="w-full h-full object-contain bg-black">
                                    <source src="{{ route('lessons.file', $currentLesson->id) }}" type="video/mp4">
                                </video>
                            @endif
                        </div>
                    @else
                        <!-- កម្មវិធីអានឯកសារ (PDF / Slide) -->
                        <div class="w-full rounded-2xl overflow-hidden shadow-md ring-1 ring-slate-200 bg-white">
                            <div class="flex items-center justify-between gap-3 px-4 py-2.5 bg-slate-800 text-white">
                                <span class="flex items-center gap-2 text-xs font-semibold min-w-0">
                                    <span class="px-2 py-0.5 rounded {{ $currentLesson->content_type === 'slide' ? 'bg-amber-500' : 'bg-rose-500' }}">{{ $currentLesson->content_type === 'slide' ? __('Slide') : __('PDF') }}</span>
                                    <span class="truncate">{{ $currentLesson->title }}.{{ $fileExt }}</span>
                                </span>
                                <span class="flex items-center gap-2 shrink-0">
                                    @if($canPreview)
                                        <a href="{{ $fileUrl }}" target="_blank" rel="noopener" class="px-2.5 py-1 rounded-md bg-white/10 hover:bg-white/20 text-xs font-semibold">{{ __('Full screen') }}</a>
                                    @endif
                                    <a href="{{ route('lessons.file', [$currentLesson->id, 'download' => 1]) }}" class="px-2.5 py-1 rounded-md bg-indigo-500 hover:bg-indigo-400 text-xs font-semibold">{{ __('Download') }}</a>
                                </span>
                            </div>
                            @if($canPreview)
                                <iframe class="w-full h-[70vh] bg-slate-100" src="{{ $fileUrl }}#view=FitH" title="{{ $currentLesson->title }}"></iframe>
                            @else
                                <div class="py-16 px-6 text-center space-y-3">
                                    <div class="w-16 h-16 mx-auto rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center">
                                        <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"/></svg>
                                    </div>
                                    <p class="text-sm font-semibold text-slate-800">{{ __('This file cannot be previewed in the browser.') }}</p>
                                    <p class="text-xs text-slate-500">{{ __('Download it to view with PowerPoint or another app.') }}</p>
                                    <a href="{{ route('lessons.file', [$currentLesson->id, 'download' => 1]) }}" class="inline-block mt-2 px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl">{{ __('Download') }} .{{ $fileExt }}</a>
                                </div>
                            @endif
                        </div>
                    @endif

                    <!-- Lesson Description / Status & Mark Complete Action -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 bg-gray-50 rounded-xl border border-gray-200">
                        <div class="space-y-0.5">
                            <p class="text-xs font-bold text-gray-500 uppercase">{{ __('Lesson Status & Notes') }}</p>
                            <p class="text-xs text-gray-600">
                                {{ $currentLesson->description ?? (($currentLesson->quiz?->questions_count ?? 0) > 0
                                    ? __('Watch the lesson, then pass the quiz to complete it and unlock the next lesson.')
                                    : __('Watch the full lesson and review any attached resources before marking as complete.')) }}
                            </p>
                        </div>
                        @php
                            $currentQuiz = $currentLesson->quiz;
                            $currentHasQuiz = ($currentQuiz?->questions_count ?? 0) > 0;
                            $currentDone = in_array($currentLesson->id, $completedLessonIds ?? []);
                        @endphp
                        @if($currentHasQuiz)
                            {{-- មេរៀនមាន Quiz៖ ជាប់ Quiz = មេរៀនបានបញ្ចប់ (ដោះសោមេរៀនបន្ទាប់) --}}
                            <div class="shrink-0 flex items-center gap-2">
                                @if($currentDone && ! $isPreview)
                                    <span class="px-3 py-2 bg-emerald-50 text-emerald-700 text-xs font-bold rounded-lg">✓ {{ __('Quiz passed') }}</span>
                                @endif
                                <a href="{{ route('student.lesson-quiz.show', [$course->slug, $currentLesson->id]) }}"
                                   class="px-4 py-2 {{ $currentDone && ! $isPreview ? 'bg-white ring-1 ring-slate-300 text-slate-700 hover:bg-slate-50' : 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm' }} text-xs font-bold rounded-lg transition">
                                    📝 {{ $currentDone && ! $isPreview ? __('Review quiz') : __('Take Lesson Quiz') }}
                                </a>
                            </div>
                        @elseif($isPreview)
                            <span class="shrink-0 px-4 py-2 bg-slate-200 text-slate-500 text-xs font-bold rounded-lg cursor-not-allowed" title="{{ __('Preview mode — progress is not saved') }}">{{ __('Mark as Complete') }}</span>
                        @else
                        <form action="{{ route('student.lessons.complete', $currentLesson->id) }}" method="POST" class="shrink-0">
                            @csrf
                            <button type="submit" class="px-4 py-2 {{ in_array($currentLesson->id, $completedLessonIds ?? []) ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-indigo-600 hover:bg-indigo-700' }} text-white text-xs font-bold rounded-lg shadow-sm transition">
                                {{ in_array($currentLesson->id, $completedLessonIds ?? []) ? '✓ ' . __('Completed') : __('Mark as Complete') }}
                            </button>
                        </form>
                        @endif
                    </div>

                    <!-- Unique Lesson Attachments / Example Files -->
                    @php
                        $uniqueAttachments = ($currentLesson->attachments ?? collect())->unique('name');
                    @endphp
                    @if($uniqueAttachments->count() > 0)
                        <div class="p-5 bg-slate-50 rounded-xl border border-slate-200 space-y-3">
                            <h3 class="text-xs font-bold text-slate-700 uppercase">📎 {{ __('Example Files & Resources') }} ({{ $uniqueAttachments->count() }})</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach($uniqueAttachments as $att)
                                    <div class="flex items-center justify-between p-3 bg-white rounded-lg border border-gray-200 text-xs">
                                        <div class="truncate pr-3">
                                            <p class="font-semibold text-gray-800 truncate">{{ $att->name }}</p>
                                            <p class="text-[11px] text-gray-400 uppercase mt-0.5">
                                                {{ pathinfo($att->name, PATHINFO_EXTENSION) }}
                                                @if(!empty($att->formatted_size))
                                                    • {{ $att->formatted_size }}
                                                @endif
                                            </p>
                                        </div>
                                        <a href="{{ route('lessons.attachments.download', $att->id) }}" class="px-3 py-1.5 bg-indigo-600 text-white font-bold rounded-lg hover:bg-indigo-700 shrink-0 transition">
                                            {{ __('Download') }}
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- REAL-TIME LESSON DISCUSSION / COMMENTS -->
                    <div id="comments-section" class="pt-6 border-t border-gray-200 space-y-5">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-extrabold text-gray-900 uppercase tracking-wide">
                                💬 {{ __('Lesson Discussion') }} (<span id="comments-count">{{ $currentLesson->comments->count() }}</span>)
                            </h3>
                            <span class="text-[11px] text-emerald-600 font-semibold flex items-center gap-1">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> {{ __('Live Discussion') }}
                            </span>
                        </div>

                        <!-- Post Comment Form -->
                        <form id="comment-form" action="{{ route('lessons.comments.store', $currentLesson->id) }}" method="POST" class="flex gap-3">
                            @csrf
                            <input type="text"
                                   name="body"
                                   required
                                   placeholder="{{ __('Ask a question or share a note about this lesson...') }}"
                                   class="flex-1 rounded-xl border-gray-300 text-xs sm:text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-sm transition shrink-0 disabled:opacity-60 disabled:cursor-wait">
                                {{ __('Post') }}
                            </button>
                        </form>

                        <!-- Comments List -->
                        <div id="comments-list" class="space-y-3">
                            @forelse($currentLesson->comments as $comment)
                                @include('student.partials.comment')
                            @empty
                                <p id="comments-empty" class="text-center text-xs text-gray-400 py-4">{{ __('No questions yet. Be the first to start the discussion!') }}</p>
                            @endforelse
                        </div>
                    </div>
                @else
                    <!-- វគ្គមិនទាន់មានមេរៀន -->
                    <div class="py-20 text-center space-y-2">
                        <div class="text-4xl">📭</div>
                        <p class="text-sm font-bold text-gray-700">{{ __('This course has no lessons yet.') }}</p>
                        <p class="text-xs text-gray-500">{{ __('Please check back later.') }}</p>
                    </div>
                @endif

            </div>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (!window.Echo) return;

            // បង្កើត element ដោយប្រើ textContent — មិនប្រើ innerHTML ជាមួយអត្ថបទរបស់ user
            const el = (tag, className, text) => {
                const node = document.createElement(tag);
                if (className) node.className = className;
                if (text !== undefined) node.textContent = text;
                return node;
            };

            // Notification ផ្ទាល់ខ្លួន
            window.Echo.private('App.Models.User.{{ auth()->id() }}')
                .notification((notification) => {
                    const list = document.getElementById('notif-list');
                    if (!list) return;

                    const link = el('a', 'flex items-start gap-3 px-4 py-3 bg-indigo-50/50 hover:bg-indigo-50 transition');
                    link.href = notification.url || '#';
                    link.appendChild(el('span', 'w-8 h-8 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center text-sm shrink-0 mt-0.5', '💬'));
                    const body = el('div', 'flex-1 min-w-0');
                    body.appendChild(el('p', 'text-xs font-semibold text-gray-800 leading-snug', notification.message || ''));
                    body.appendChild(el('p', 'text-[10px] text-indigo-600 font-bold mt-1', @json(__('Just now'))));
                    link.appendChild(body);
                    list.prepend(link);
                });

            @if($currentLesson)
                // ការពិភាក្សាមេរៀន Real-time
                const instructorLabel = @json(__('Instructor'));

                window.Echo.private('lesson.{{ $currentLesson->id }}')
                    .listen('.comment.posted', (e) => {
                        const c = e.commentData;
                        const list = document.getElementById('comments-list');
                        if (!list || !c || document.getElementById('comment-' + c.id)) return;

                        document.getElementById('comments-empty')?.remove();

                        const card = el('div', 'p-4 bg-gray-50 rounded-xl border border-gray-100 flex items-start justify-between gap-3');
                        card.id = 'comment-' + c.id;
                        const wrap = el('div', 'space-y-1');
                        const head = el('div', 'flex items-center gap-2');
                        head.appendChild(el('span', 'font-bold text-xs text-gray-900', c.user_name));
                        if (c.is_instructor) {
                            head.appendChild(el('span', 'px-2 py-0.5 bg-indigo-100 text-indigo-700 text-[10px] font-bold rounded-full', instructorLabel));
                        }
                        head.appendChild(el('span', 'text-[11px] text-gray-400', c.created_at));
                        wrap.appendChild(head);
                        wrap.appendChild(el('p', 'text-xs sm:text-sm text-gray-700 leading-relaxed', c.comment));
                        card.appendChild(wrap);
                        list.prepend(card);
                        window.updateCommentCount?.();
                    })
                    .listen('.comment.deleted', (e) => {
                        document.getElementById('comment-' + e.comment_id)?.remove();
                        window.updateCommentCount?.();
                    });
            @endif
        });
    </script>

    @if($currentLesson)
    <script>
        // Post / Delete comment ដោយមិន reload ទំព័រ (fetch + JSON)
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('comment-form');
            const list = document.getElementById('comments-list');
            if (!form || !list) return;

            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const emptyText = @json(__('No questions yet. Be the first to start the discussion!'));
            const failText = @json(__('Something went wrong. Please try again.'));

            const headers = () => {
                const h = { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' };
                // ឱ្យ broadcast()->toOthers() មិនផ្ញើត្រឡប់មកខ្លួនឯង
                if (window.Echo?.socketId?.()) h['X-Socket-ID'] = window.Echo.socketId();
                return h;
            };
            const setCount = () => {
                const n = list.querySelectorAll('[id^="comment-"]').length;
                document.getElementById('comments-count').textContent = n;
                if (n === 0 && !document.getElementById('comments-empty')) {
                    const p = document.createElement('p');
                    p.id = 'comments-empty';
                    p.className = 'text-center text-xs text-gray-400 py-4';
                    p.textContent = emptyText;
                    list.appendChild(p);
                }
            };
            window.updateCommentCount = setCount;

            // Post
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const input = form.querySelector('[name="body"]');
                const btn = form.querySelector('button[type="submit"]');
                if (!input.value.trim()) return;
                btn.disabled = true;
                try {
                    const res = await fetch(form.action, { method: 'POST', headers: headers(), body: new FormData(form) });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) throw new Error(data.errors?.body?.[0] || data.message || failText);
                    document.getElementById('comments-empty')?.remove();
                    list.insertAdjacentHTML('afterbegin', data.html);
                    input.value = '';
                    setCount();
                    window.toast(data.message, 'success');
                } catch (err) {
                    window.toast(err.message || failText, 'error');
                } finally {
                    btn.disabled = false;
                    input.focus();
                }
            });

            // Delete (ក្រោយផ្ទាំងបញ្ជាក់យល់ព្រម)
            list.addEventListener('submit', async (e) => {
                const del = e.target.closest('form.js-comment-delete');
                if (!del) return;
                e.preventDefault();
                const card = del.closest('[id^="comment-"]');
                card.style.opacity = '.5';
                try {
                    const res = await fetch(del.action, { method: 'POST', headers: headers(), body: new FormData(del) });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) throw new Error(data.message || failText);
                    card.remove();
                    setCount();
                    window.toast(data.message, 'success');
                } catch (err) {
                    card.style.opacity = '';
                    window.toast(err.message || failText, 'error');
                }
            });
        });
    </script>
    @endif

    {{-- សារជូនដំណឹង (Toast) + ផ្ទាំងបញ្ជាក់រួម --}}
    @include('partials.toast')
    @include('partials.confirm-dialog')
</body>
</html>