<x-app-layout>
    <x-slot name="title">{{ __('Courses') }}</x-slot>
    <x-slot name="header">
        <a href="{{ route('admin.dashboard') }}" class="text-xs font-semibold text-indigo-600 hover:underline">← {{ __('Admin Dashboard') }}</a>
        <h2 class="mt-0.5">{{ __('Course Moderation') }}</h2>
    </x-slot>

    @php
        $tabs = ['' => [__('All'), 'all'], 'pending' => [__('Pending review'), 'pending'], 'published' => [__('Published'), 'published'], 'draft' => [__('Draft'), 'draft']];
        $statusBadge = [
            'published' => ['bg-emerald-50 text-emerald-700', 'bg-emerald-500', __('Published')],
            'pending'   => ['bg-sky-50 text-sky-700', 'bg-sky-500', __('Pending review')],
            'draft'     => ['bg-amber-50 text-amber-800', 'bg-amber-500', __('Draft')],
        ];
    @endphp

    <div class="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">

        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex bg-white ring-1 ring-slate-200 rounded-xl p-1 text-sm font-semibold overflow-x-auto scrollbar-none">
                @foreach($tabs as $key => [$label, $countKey])
                    <a href="{{ route('admin.courses.index', array_filter(['status' => $key, 'q' => request('q')])) }}"
                       class="px-3.5 py-1.5 rounded-lg whitespace-nowrap transition {{ (string) request('status') === (string) $key ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                        {{ $label }} <span class="opacity-70">{{ $statusCounts[$countKey] }}</span>
                    </a>
                @endforeach
            </div>
            <form method="GET" class="relative md:w-80">
                @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Search course title...') }}"
                       class="w-full pl-9 rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </form>
        </div>

        <div class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs font-semibold uppercase tracking-wider">
                        <tr>
                            <th class="px-5 py-3">{{ __('Course') }}</th>
                            <th class="px-5 py-3 hidden md:table-cell">{{ __('Instructor') }}</th>
                            <th class="px-5 py-3 hidden lg:table-cell">{{ __('Content') }}</th>
                            <th class="px-5 py-3">{{ __('Status') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($courses as $course)
                            @php $published = $course->status === 'published'; @endphp
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <x-course-thumb :course="$course" icon-size="w-4 h-4" class="w-16 rounded-md shrink-0" />
                                        <div class="min-w-0">
                                            <a href="{{ route('courses.show', $course->slug) }}" target="_blank" class="font-semibold text-slate-900 hover:text-indigo-600 line-clamp-1">{{ $course->title }}</a>
                                            <p class="text-xs text-slate-500">{{ $course->category->name ?? __('General') }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 hidden md:table-cell">
                                    <div class="flex items-center gap-2">
                                        <x-avatar :user="$course->teacher" size="w-6 h-6 text-[10px]" tone="bg-slate-200 text-slate-600" />
                                        <span class="text-slate-700 truncate">{{ $course->teacher->name ?? '—' }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 hidden lg:table-cell text-xs text-slate-500">
                                    {{ trans_choice(':count lesson|:count lessons', $course->lessons_count, ['count' => $course->lessons_count]) }}
                                    • {{ trans_choice(':count student|:count students', $course->students_count, ['count' => $course->students_count]) }}
                                </td>
                                <td class="px-5 py-3.5">
                                    @php [$badgeTone, $dotTone, $badgeLabel] = $statusBadge[$course->status] ?? $statusBadge['draft']; @endphp
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2 py-1 rounded-md whitespace-nowrap {{ $badgeTone }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $dotTone }}"></span>
                                        {{ $badgeLabel }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <form action="{{ route('admin.courses.toggleStatus', $course->id) }}" method="POST" class="inline"
                                          @if($published) data-confirm="{{ __('Unpublish this course? Students will no longer find it.') }}" data-confirm-ok="{{ __('Unpublish') }}" @endif>
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $published ? 'ring-1 ring-slate-300 text-slate-700 hover:bg-slate-50' : 'bg-emerald-600 text-white hover:bg-emerald-700' }}">
                                            {{ $published ? __('Unpublish') : __('Publish') }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-12 text-center text-sm text-slate-400">{{ __('No courses found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($courses->hasPages())
                <div class="px-5 py-4 border-t border-slate-100">{{ $courses->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
