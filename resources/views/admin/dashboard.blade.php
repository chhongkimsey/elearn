<x-app-layout>
    <x-slot name="title">{{ __('Admin') }}</x-slot>
    <x-slot name="header">
        <div class="flex flex-wrap justify-between items-center gap-3">
            <div>
                <h2>{{ __('Admin Dashboard') }}</h2>
                <p class="text-sm text-slate-500 mt-0.5">{{ __('Overview of users, courses and learning activity.') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.categories.index') }}" class="px-4 py-2 bg-white ring-1 ring-slate-300 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-50">{{ __('Categories') }}</a>
                <a href="{{ route('admin.enrollments.index') }}" class="px-4 py-2 bg-white ring-1 ring-slate-300 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-50">{{ __('Enrollments') }}</a>
                <a href="{{ route('admin.users.index') }}" class="px-4 py-2 bg-white ring-1 ring-slate-300 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-50">{{ __('Users') }}</a>
                <a href="{{ route('admin.courses.index') }}" class="px-4 py-2 bg-indigo-600 rounded-xl text-sm font-semibold text-white hover:bg-indigo-700 shadow-sm">{{ __('Courses') }}</a>
            </div>
        </div>
    </x-slot>

    @php
        $roleBadge = fn ($role) => match ($role) {
            'admin'   => 'bg-rose-50 text-rose-700 ring-rose-600/20',
            'teacher' => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            default   => 'bg-slate-50 text-slate-600 ring-slate-500/20',
        };
    @endphp

    <div class="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        <!-- Stats -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach([
                [__('Users'), $stats['total_users'], __(':t teachers • :s students', ['t' => $stats['total_teachers'], 's' => $stats['total_students']]), 'bg-indigo-50 text-indigo-600', 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z', route('admin.users.index')],
                [__('Courses'), $stats['total_courses'], __(':p published • :d draft', ['p' => $stats['published'], 'd' => $stats['drafts']]), 'bg-violet-50 text-violet-600', 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253', route('admin.courses.index')],
                [__('Enrollments'), $stats['total_enrolls'], __('+:n this week', ['n' => $stats['enrolls_week']]), 'bg-emerald-50 text-emerald-600', 'M13 7h8m0 0v8m0-8l-8 8-4-4-6 6', route('admin.enrollments.index')],
                [__('Awaiting review'), $stats['pending'], __(':n drafts in progress', ['n' => $stats['drafts']]), 'bg-amber-50 text-amber-600', 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', route('admin.courses.index', ['status' => 'pending'])],
            ] as [$label, $value, $sub, $tone, $icon, $link])
                <div class="relative bg-white rounded-2xl ring-1 ring-slate-200 p-5 {{ $link ? 'hover:ring-indigo-300 transition' : '' }}">
                    <div class="flex items-start justify-between">
                        <p class="text-sm font-medium text-slate-500">{{ $label }}</p>
                        <span class="w-9 h-9 rounded-xl {{ $tone }} flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                        </span>
                    </div>
                    <p class="mt-2 text-3xl font-extrabold text-slate-900">{{ $value }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $sub }}</p>
                    @if($link)<a href="{{ $link }}" class="absolute inset-0" aria-label="{{ $label }}"></a>@endif
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <!-- Pending courses -->
            <section class="lg:col-span-1 bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-bold text-slate-900">{{ __('Awaiting review') }}</h3>
                    <a href="{{ route('admin.courses.index', ['status' => 'pending']) }}" class="text-xs font-semibold text-indigo-600 hover:underline">{{ __('View all') }}</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($pendingCourses as $course)
                        <div class="px-5 py-3.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('courses.show', $course->slug) }}" class="block text-sm font-semibold text-slate-800 truncate hover:text-indigo-600">{{ $course->title }}</a>
                                <p class="text-xs text-slate-500">
                                    @if($course->status === 'pending')<span class="font-semibold text-amber-600">{{ __('Pending review') }}</span> •@endif
                                    {{ $course->teacher->name ?? '—' }} • {{ trans_choice(':count lesson|:count lessons', $course->lessons_count, ['count' => $course->lessons_count]) }}
                                </p>
                            </div>
                            <form action="{{ route('admin.courses.toggleStatus', $course->id) }}" method="POST">
                                @csrf @method('PATCH')
                                <button class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg">{{ __('Publish') }}</button>
                            </form>
                        </div>
                    @empty
                        <p class="px-5 py-8 text-center text-sm text-slate-400">🎉 {{ __('Nothing to review.') }}</p>
                    @endforelse
                </div>
            </section>

            <!-- Recent users -->
            <section class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-bold text-slate-900">{{ __('New users') }}</h3>
                    <a href="{{ route('admin.users.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">{{ __('View all') }}</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach($recentUsers as $u)
                        <div class="px-5 py-3 flex items-center gap-3">
                            <x-avatar :user="$u" size="w-8 h-8 text-[11px]" tone="bg-slate-200 text-slate-600" />
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-slate-800 truncate">{{ $u->name }}</p>
                                <p class="text-xs text-slate-500 truncate">{{ $u->email }}</p>
                            </div>
                            <span class="text-[11px] font-semibold px-2 py-0.5 rounded-md ring-1 ring-inset {{ $roleBadge($u->role) }}">{{ __(ucfirst($u->role)) }}</span>
                        </div>
                    @endforeach
                </div>
            </section>

            <!-- Recent courses -->
            <section class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-bold text-slate-900">{{ __('Latest courses') }}</h3>
                    <a href="{{ route('admin.courses.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">{{ __('View all') }}</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach($recentCourses as $course)
                        <div class="px-5 py-3 flex items-center gap-3">
                            <x-course-thumb :course="$course" icon-size="w-4 h-4" class="w-14 rounded-md shrink-0" />
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('courses.show', $course->slug) }}" class="block text-sm font-semibold text-slate-800 truncate hover:text-indigo-600">{{ $course->title }}</a>
                                <p class="text-xs text-slate-500 truncate">{{ $course->teacher->name ?? '—' }} • {{ trans_choice(':count student|:count students', $course->students_count, ['count' => $course->students_count]) }}</p>
                            </div>
                            <span class="w-2 h-2 rounded-full shrink-0 {{ $course->status === 'published' ? 'bg-emerald-500' : 'bg-amber-400' }}" title="{{ $course->status === 'published' ? __('Published') : __('Draft') }}"></span>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
