{{--
    កាតវគ្គសិក្សា (ទំព័រដើម និងទំព័រ Browse Courses)
    $course ត្រូវមាន lessons_count, students_count, lessons_sum_duration, reviews_avg_rating
--}}
@props(['course', 'enrolledIds' => []])

@php
    $user = auth()->user();
    $levelStyles = [
        'beginner'     => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'intermediate' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
        'advanced'     => 'bg-rose-50 text-rose-700 ring-rose-600/20',
    ];
    // បំប្លែងវិនាទី → "4.5 ម៉ោង" ឬ "35 នាទី"
    $seconds = (int) $course->lessons_sum_duration;
    $duration = ! $seconds ? null : ($seconds >= 3600
        ? __(':count Hours', ['count' => rtrim(rtrim(number_format($seconds / 3600, 1), '0'), '.')])
        : __(':count Min', ['count' => (int) ceil($seconds / 60)]));
    $isOwner = $course->isOwnedBy($user);
    // ម្ចាស់វគ្គមិនរាប់ថា "បានចុះឈ្មោះ" ទេ — បង្ហាញ Manage Course ជំនួស
    $isEnrolled = ! $isOwner && in_array($course->id, $enrolledIds);
    $level = $course->level ?? 'beginner';
@endphp

<article class="group bg-white rounded-2xl ring-1 ring-slate-200 shadow-sm overflow-hidden flex flex-col hover:-translate-y-1 hover:shadow-xl hover:shadow-slate-200/80 transition-all duration-200">
    <!-- Thumbnail 16:9 -->
    <a href="{{ route('courses.show', $course->slug) }}" class="block">
    <x-course-thumb :course="$course">
        <span class="absolute top-3 left-3 bg-white/95 backdrop-blur text-slate-800 text-[11px] font-semibold px-2.5 py-1 rounded-full shadow-sm">
            {{ $course->category->name ?? __('General') }}
        </span>
        @if($isEnrolled)
            <span class="absolute top-3 right-3 bg-emerald-500 text-white text-[11px] font-semibold px-2.5 py-1 rounded-full shadow-sm">✓ {{ __('Enrolled') }}</span>
        @endif
    </x-course-thumb>
    </a>

    <div class="p-5 flex-1 flex flex-col gap-3">
        <!-- Level + Rating -->
        <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold px-2 py-0.5 rounded-md ring-1 ring-inset {{ $levelStyles[$level] }}">{{ __(ucfirst($level)) }}</span>
            <span class="flex items-center gap-1 text-xs text-slate-500">
                <svg class="w-3.5 h-3.5 text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                {{ $course->reviews_avg_rating ? number_format($course->reviews_avg_rating, 1) : '—' }}
            </span>
        </div>

        <!-- Title (២ ជួរ) -->
        <h3 class="font-bold text-base leading-snug text-slate-900 line-clamp-2 min-h-[2.75rem] group-hover:text-indigo-600 transition">
            <a href="{{ route('courses.show', $course->slug) }}">{{ $course->title }}</a>
        </h3>

        <!-- Instructor -->
        <div class="flex items-center gap-2">
            <x-avatar :user="$course->teacher" size="w-6 h-6 text-[10px]" tone="bg-slate-200 text-slate-600" />
            <span class="text-xs text-slate-600 truncate">{{ $course->teacher->name ?? __('Unknown instructor') }}</span>
        </div>

        <!-- Lessons • Hours • Students -->
        <div class="flex items-center gap-3 text-xs text-slate-500">
            <span class="flex items-center gap-1">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                {{ trans_choice(':count Lesson|:count Lessons', $course->lessons_count, ['count' => $course->lessons_count]) }}
            </span>
            @if($duration)
                <span class="flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    {{ $duration }}
                </span>
            @endif
            <span class="flex items-center gap-1">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                {{ $course->students_count }}
            </span>
        </div>

        <!-- Price + Action -->
        <div class="mt-auto pt-4 border-t border-slate-100 flex items-center justify-between">
            <span class="text-lg font-extrabold text-emerald-600">{{ __('Free') }}</span>
            @if($isEnrolled)
                <a href="{{ route('student.learn', $course->slug) }}" class="px-4 py-2 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-xs font-semibold rounded-lg transition">{{ __('Continue Learning') }} →</a>
            @elseif($isOwner)
                <a href="{{ route('teacher.courses.edit', $course->id) }}" class="px-4 py-2 bg-slate-100 text-slate-700 hover:bg-slate-200 text-xs font-semibold rounded-lg transition">{{ __('Manage Course') }}</a>
            @elseif($user)
                <form action="{{ route('courses.enroll', $course->id) }}" method="POST">
                    @csrf
                    <button class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">{{ __('Enroll Now') }}</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">{{ __('Enroll Now') }}</a>
            @endif
        </div>
    </div>
</article>
