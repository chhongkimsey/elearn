<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>eLearn — {{ __('Elevate Your Skills') }}</title>
    @include('partials.head')
</head>
<body class="font-sans bg-slate-50 text-slate-800 flex flex-col min-h-screen antialiased">

@php
    $user = auth()->user();

@endphp

    @include('partials.site-nav')

    <!-- ================= HERO ================= -->
    <section class="relative overflow-hidden bg-gradient-to-br from-indigo-700 via-indigo-600 to-indigo-700 text-white">
        <div class="absolute inset-0 bg-grid"></div>
                <div class="absolute -top-24 -right-24 w-80 h-80 bg-indigo-300/20 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-32 -left-16 w-80 h-80 bg-indigo-400/20 rounded-full blur-3xl"></div>

        <div class="relative max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-14 text-center space-y-4">
            <span class="inline-flex items-center gap-2 px-3 py-1 bg-white/10 ring-1 ring-white/20 text-indigo-100 text-xs font-semibold rounded-full">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                {{ __('Start Learning Today') }}
            </span>
            <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight leading-tight">{{ __('Upgrade Your Skills with Real-World Courses') }}</h1>
            <p class="text-indigo-50/90 text-base sm:text-lg max-w-2xl mx-auto">{{ __('Interactive classrooms, real-time community discussions, and verified certificates upon completion.') }}</p>

            <!-- Search (Icon + Input + Button ក្នុងប្រអប់តែមួយ) -->
            <form action="{{ route('home') }}#courses" method="GET" class="pt-3 max-w-xl mx-auto">
                <div class="flex items-center bg-white rounded-2xl shadow-lg shadow-indigo-900/20 ring-1 ring-white/20 p-1.5 focus-within:ring-4 focus-within:ring-indigo-300/50 transition">
                    <svg class="w-5 h-5 text-slate-400 ml-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="{{ __('Search courses by title...') }}"
                           class="flex-1 min-w-0 border-0 bg-transparent px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-0">
                    @if(request('category'))
                        <input type="hidden" name="category" value="{{ request('category') }}">
                    @endif
                    <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-xl text-sm transition shrink-0">
                        {{ __('Search') }}
                    </button>
                </div>
            </form>
        </div>
    </section>

    <!-- ================= COURSES ================= -->
    <main id="courses" data-ajax-region class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 flex-1 w-full space-y-6 scroll-mt-20 transition-opacity">

        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
            <div>
                <h2 class="text-2xl font-extrabold text-slate-900">{{ __('Explore Courses') }}</h2>
                <p class="text-sm text-slate-500 mt-1">
                    @if(request('search'))
                        {{ __('Results for ":term"', ['term' => request('search')]) }} — {{ $courses->total() }} {{ __('courses') }}
                    @else
                        {{ $courses->total() }} {{ __('courses available') }}
                    @endif
                </p>
            </div>
        </div>

        <!-- Category Pills -->
        <div class="flex items-center gap-2 overflow-x-auto pb-1 scrollbar-none">
            @php
                $pillBase = 'px-4 py-2 rounded-full text-xs font-semibold transition whitespace-nowrap border';
                $pillActive = 'bg-indigo-600 border-indigo-600 text-white shadow-sm';
                $pillIdle = 'bg-white border-slate-200 text-slate-600 hover:border-indigo-300 hover:text-indigo-600';
            @endphp
            <a href="{{ route('home', array_filter(['search' => request('search')])) }}#courses"
               class="{{ $pillBase }} {{ !request('category') ? $pillActive : $pillIdle }}">
                {{ __('All Courses') }}
            </a>
            @foreach($categories as $category)
                <a href="{{ route('home', array_filter(['category' => $category->id, 'search' => request('search')])) }}#courses"
                   class="{{ $pillBase }} {{ request('category') == $category->id ? $pillActive : $pillIdle }}">
                    {{ $category->name }}
                </a>
            @endforeach
        </div>

        <!-- Course Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($courses as $course)
                <x-course-card :course="$course" :enrolled-ids="$enrolledIds" />
            @empty
                <div class="col-span-full py-16 text-center bg-white rounded-2xl ring-1 ring-slate-200">
                    <svg class="w-12 h-12 mx-auto text-slate-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
                    <p class="mt-3 text-base font-semibold text-slate-700">{{ __('No courses found matching your criteria.') }}</p>
                    <a href="{{ route('home') }}#courses" class="mt-2 inline-block text-indigo-600 hover:underline text-sm font-semibold">{{ __('Clear Filters') }}</a>
                </div>
            @endforelse
        </div>

        <div class="pt-4">
            {{ $courses->fragment('courses')->links() }}
        </div>
    </main>

    <!-- ================= ABOUT ================= -->
    <section id="about" class="bg-white border-t border-slate-200 scroll-mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 grid lg:grid-cols-2 gap-10 items-center">
            <div class="space-y-4">
                <p class="text-xs font-bold uppercase tracking-wider text-indigo-600">{{ __('About eLearn') }}</p>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ __('Learn from teachers, then teach what you know.') }}</h2>
                <p class="text-slate-600">{{ __('eLearn is a bilingual (English / Khmer) learning platform. Follow structured lessons, discuss each lesson live with your classmates and instructor, take a final quiz, and earn a verifiable certificate.') }}</p>
                <div class="grid grid-cols-3 gap-4 pt-2">
                    <div><p class="text-2xl font-extrabold text-slate-900">{{ $stats['courses'] }}</p><p class="text-xs text-slate-500">{{ __('Courses') }}</p></div>
                    <div><p class="text-2xl font-extrabold text-slate-900">{{ $stats['students'] }}</p><p class="text-xs text-slate-500">{{ __('Learners') }}</p></div>
                    <div><p class="text-2xl font-extrabold text-slate-900">{{ $stats['teachers'] }}</p><p class="text-xs text-slate-500">{{ __('Instructors') }}</p></div>
                </div>
            </div>
            <div class="grid sm:grid-cols-3 gap-4">
                @foreach([
                    ['M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z', __('Video lessons'), __('Learn at your own pace and track your progress.')],
                    ['M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z', __('Live discussion'), __('Ask questions and get answers in real time.')],
                    ['M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z', __('Certificates'), __('Pass the final quiz and download your certificate.')],
                ] as [$icon, $title, $text])
                    <div class="p-5 rounded-2xl bg-slate-50 ring-1 ring-slate-200">
                        <span class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                        </span>
                        <p class="mt-3 font-bold text-sm text-slate-900">{{ $title }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    @include('partials.site-footer')

</body>
</html>
