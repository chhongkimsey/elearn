<x-app-layout>
    <x-slot name="title">{{ __('Teacher Studio') }}</x-slot>
    <x-slot name="header">
        <div class="flex flex-wrap justify-between items-center gap-3">
            <div>
                <h2>{{ __('Teacher Studio') }}</h2>
                <p class="text-sm text-slate-500 mt-0.5">{{ __('Create and manage the courses you teach.') }}</p>
            </div>
            <a href="{{ route('teacher.courses.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                {{ __('Create Course') }}
            </a>
        </div>
    </x-slot>

    <div class="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        <!-- Stats -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach([
                [__('Courses'), $stats['courses'], 'bg-indigo-50 text-indigo-600', 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253', null],
                [__('Published'), $stats['published'], 'bg-emerald-50 text-emerald-600', 'M5 13l4 4L19 7', null],
                [__('Students'), $stats['students'], 'bg-sky-50 text-sky-600', 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z', null],
                [__('Courses I\'m learning'), $stats['learning'], 'bg-amber-50 text-amber-600', 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422A12.083 12.083 0 0118.82 17.5L12 21l-6.82-3.5a12.083 12.083 0 01.66-6.922L12 14z', route('student.dashboard')],
            ] as [$label, $value, $tone, $icon, $link])
                <div class="relative bg-white rounded-2xl ring-1 ring-slate-200 p-5 flex items-center gap-4 {{ $link ? 'hover:ring-indigo-300 transition' : '' }}">
                    <span class="w-11 h-11 rounded-xl {{ $tone }} flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                    </span>
                    <span>
                        <span class="block text-2xl font-extrabold text-slate-900">{{ $value }}</span>
                        <span class="block text-xs text-slate-500">{{ $label }}</span>
                    </span>
                    @if($link)
                        {{-- ធ្វើឱ្យកាតទាំងមូលចុចបាន --}}
                        <a href="{{ $link }}" class="absolute inset-0" aria-label="{{ $label }}"></a>
                    @endif
                </div>
            @endforeach
        </div>

        <!-- Courses -->
        <div>
            <h3 class="text-lg font-bold text-slate-900 mb-4">{{ __('My Courses') }}</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse($courses as $course)
                    <article class="group bg-white rounded-2xl ring-1 ring-slate-200 shadow-sm overflow-hidden flex flex-col hover:-translate-y-1 hover:shadow-lg transition-all duration-200">
                        <a href="{{ route('teacher.courses.edit', $course->id) }}" class="block">
                            <x-course-thumb :course="$course">
                                <span class="absolute top-3 left-3 bg-white/95 text-slate-800 text-[11px] font-semibold px-2.5 py-1 rounded-full shadow-sm">{{ $course->category->name ?? __('General') }}</span>
                                @php
                                    [$stTone, $stLabel] = [
                                        'published' => ['bg-emerald-500 text-white', __('Published')],
                                        'pending'   => ['bg-sky-500 text-white', __('Pending review')],
                                    ][$course->status] ?? ['bg-amber-400 text-amber-950', __('Draft')];
                                @endphp
                                <span class="absolute top-3 right-3 text-[11px] font-semibold px-2.5 py-1 rounded-full shadow-sm {{ $stTone }}">{{ $stLabel }}</span>
                            </x-course-thumb>
                        </a>
                        <div class="p-5 flex-1 flex flex-col gap-3">
                            <h4 class="font-bold text-base leading-snug text-slate-900 line-clamp-2 min-h-[2.75rem]">
                                <a href="{{ route('teacher.courses.edit', $course->id) }}" class="hover:text-indigo-600">{{ $course->title }}</a>
                            </h4>
                            <div class="flex items-center gap-4 text-xs text-slate-500">
                                <span>{{ trans_choice(':count lesson|:count lessons', $course->lessons_count, ['count' => $course->lessons_count]) }}</span>
                                <span>{{ trans_choice(':count student|:count students', $course->students_count, ['count' => $course->students_count]) }}</span>
                                <span class="flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    {{ $course->reviews_avg_rating ? number_format($course->reviews_avg_rating, 1) : '—' }}
                                </span>
                            </div>
                            <div class="mt-auto pt-4 border-t border-slate-100 grid grid-cols-4 gap-2 text-xs font-semibold">
                                <a href="{{ route('teacher.courses.edit', $course->id) }}" class="text-center py-2 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700 transition">{{ __('Curriculum') }}</a>
                                <a href="{{ route('teacher.quiz.manage', $course->id) }}" class="text-center py-2 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 transition">{{ __('Quiz') }}</a>
                                <a href="{{ route('teacher.courses.students', $course->id) }}" class="text-center py-2 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 transition">{{ __('Students') }}</a>
                                <a href="{{ route('student.learn', $course->slug) }}" class="text-center py-2 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 transition">{{ __('Preview') }}</a>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full text-center py-16 bg-white rounded-2xl ring-1 ring-slate-200">
                        <div class="w-14 h-14 mx-auto rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        </div>
                        <p class="mt-4 font-semibold text-slate-800">{{ __('You have not created any courses yet.') }}</p>
                        <p class="text-sm text-slate-500 mt-1">{{ __('Share what you know — create your first course.') }}</p>
                        <a href="{{ route('teacher.courses.create') }}" class="mt-4 inline-block px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl">{{ __('Create Course') }}</a>
                    </div>
                @endforelse
            </div>
            <div class="mt-6">{{ $courses->links() }}</div>
        </div>
    </div>
</x-app-layout>
