<x-app-layout>
    <x-slot name="title">{{ __('Enrollments') }}</x-slot>
    <x-slot name="header">
        <a href="{{ route('admin.dashboard') }}" class="text-xs font-semibold text-indigo-600 hover:underline">← {{ __('Admin Dashboard') }}</a>
        <h2 class="mt-0.5">{{ __('Enrollments') }}</h2>
    </x-slot>

    <div class="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">

        <!-- Filter -->
        <form method="GET" class="flex flex-col md:flex-row gap-3">
            <select name="course" onchange="this.form.submit()" class="md:w-80 rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">{{ __('All courses') }}</option>
                @foreach($courses as $c)
                    <option value="{{ $c->id }}" @selected(request('course') == $c->id)>{{ $c->title }}</option>
                @endforeach
            </select>
            <div class="relative flex-1 md:max-w-sm">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Search student name or email...') }}"
                       class="w-full pl-9 rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            @if(request()->hasAny(['course', 'q']))
                <a href="{{ route('admin.enrollments.index') }}" class="self-center text-sm font-semibold text-slate-500 hover:text-slate-800">{{ __('Clear Filters') }}</a>
            @endif
        </form>

        <div class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs font-semibold uppercase tracking-wider">
                        <tr>
                            <th class="px-5 py-3">{{ __('Student') }}</th>
                            <th class="px-5 py-3">{{ __('Course') }}</th>
                            <th class="px-5 py-3 hidden md:table-cell">{{ __('Enrolled') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($enrollments as $enrollment)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <x-avatar :user="$enrollment->user" size="w-8 h-8 text-[11px]" tone="bg-slate-200 text-slate-600" />
                                        <div class="min-w-0">
                                            <p class="font-semibold text-slate-900 truncate">{{ $enrollment->user->name ?? '—' }}</p>
                                            <p class="text-xs text-slate-500 truncate">{{ $enrollment->user->email ?? '' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('courses.show', $enrollment->course->slug ?? '') }}" target="_blank" class="font-medium text-slate-800 hover:text-indigo-600 line-clamp-1">{{ $enrollment->course->title ?? '—' }}</a>
                                    <p class="text-xs text-slate-500">{{ $enrollment->course->teacher->name ?? '' }}</p>
                                </td>
                                <td class="px-5 py-3.5 hidden md:table-cell text-xs text-slate-500">{{ ($enrollment->enrolled_at ?? $enrollment->created_at)?->translatedFormat('d M Y') }}</td>
                                <td class="px-5 py-3.5 text-right">
                                    <form action="{{ route('admin.enrollments.destroy', $enrollment) }}" method="POST"
                                          data-confirm="{{ __('Remove this student from the course? Their progress is kept.') }}" data-confirm-ok="{{ __('Remove') }}">
                                        @csrf @method('DELETE')
                                        <button class="px-3 py-1.5 rounded-lg text-xs font-semibold text-rose-600 ring-1 ring-rose-200 hover:bg-rose-50">{{ __('Remove') }}</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-12 text-center text-sm text-slate-400">{{ __('No enrollments found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($enrollments->hasPages())
                <div class="px-5 py-4 border-t border-slate-100">{{ $enrollments->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
