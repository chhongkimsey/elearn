<x-app-layout>
    <x-slot name="title">{{ __('Student Progress') }} — {{ $course->title }}</x-slot>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <a href="{{ route('teacher.courses.edit', $course->id) }}" class="text-xs font-semibold text-indigo-600 hover:underline">← {{ $course->title }}</a>
                <h2 class="mt-0.5">{{ __('Student Progress') }}</h2>
            </div>
            @if($rows->isNotEmpty() || request('q'))
                <a href="{{ route('teacher.courses.students.export', $course) }}" class="inline-flex items-center gap-2 px-4 py-2 bg-white ring-1 ring-slate-300 hover:bg-slate-50 text-slate-700 text-sm font-semibold rounded-xl">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    {{ __('Export CSV') }}
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        <!-- សង្ខេប -->
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            @foreach(array_filter([
                [__('Students'), $summary['students'], null],
                [__('Average progress'), $summary['avg_progress'] . '%', null],
                [__('Completed (certified)'), $summary['completed'], null],
                $hasQuiz ? [__('Quiz pass rate'), $summary['pass_rate'] !== null ? $summary['pass_rate'] . '%' : '—', $summary['avg_score'] !== null ? __('Average best score :score%', ['score' => $summary['avg_score']]) : null] : null,
                [__('Active this week'), $summary['active_week'], null],
            ]) as [$label, $value, $sub])
                <div class="bg-white rounded-2xl ring-1 ring-slate-200 p-5">
                    <p class="text-sm text-slate-500">{{ $label }}</p>
                    <p class="mt-1 text-2xl font-extrabold text-slate-900">{{ $value }}</p>
                    @if($sub)<p class="text-xs text-slate-500 mt-0.5">{{ $sub }}</p>@endif
                </div>
            @endforeach
        </div>

        <!-- ស្វែងរក / តម្រៀប -->
        <form method="GET" class="flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1 sm:max-w-sm">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Search student name or email...') }}"
                       class="w-full pl-9 rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <select name="sort" onchange="this.form.submit()" class="sm:w-56 rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                @foreach(['activity' => __('Sort: last activity'), 'progress' => __('Sort: progress'), 'score' => __('Sort: quiz score'), 'name' => __('Sort: name')] as $key => $label)
                    <option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </form>

        <!-- តារាងសិស្ស -->
        <div class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs font-semibold uppercase tracking-wider">
                        <tr>
                            <th class="px-5 py-3">{{ __('Student') }}</th>
                            <th class="px-5 py-3 min-w-[180px]">{{ __('Lessons') }}</th>
                            @if($hasQuiz)<th class="px-5 py-3">{{ __('Final quiz') }}</th>@endif
                            <th class="px-5 py-3 hidden md:table-cell">{{ __('Last activity') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($rows as $r)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <x-avatar :user="$r['user']" size="w-9 h-9 text-xs" tone="bg-slate-200 text-slate-600" />
                                        <div class="min-w-0">
                                            <p class="font-semibold text-slate-900 truncate">
                                                {{ $r['name'] }}
                                                @if($r['certified'])<span title="{{ __('Certificate issued') }}">🎓</span>@endif
                                            </p>
                                            <p class="text-xs text-slate-500 truncate">{{ $r['email'] }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden">
                                            <div class="h-full rounded-full {{ $r['progress'] >= 100 ? 'bg-emerald-500' : 'bg-indigo-600' }}" style="width: {{ $r['progress'] }}%"></div>
                                        </div>
                                        <span class="text-xs font-semibold text-slate-700 w-10 text-right">{{ $r['progress'] }}%</span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 mt-1">{{ $r['completed'] }}/{{ $r['total_lessons'] }} {{ __('Lessons') }}</p>
                                </td>
                                @if($hasQuiz)
                                    <td class="px-5 py-3.5">
                                        @if($r['best_score'] !== null)
                                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2 py-1 rounded-md {{ $r['passed'] ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                                {{ $r['best_score'] }}% {{ $r['passed'] ? '✓' : '' }}
                                            </span>
                                            <p class="text-[11px] text-slate-500 mt-1">
                                                {{ trans_choice(':count attempt|:count attempts', $r['attempts'], ['count' => $r['attempts']]) }}
                                                @if($r['tab_switches'])
                                                    • <span class="text-amber-600 font-semibold" title="{{ __('Times the student left the quiz page') }}">⚠ {{ $r['tab_switches'] }}</span>
                                                @endif
                                            </p>
                                        @else
                                            <span class="text-xs text-slate-400">{{ __('Not taken') }}</span>
                                        @endif
                                    </td>
                                @endif
                                <td class="px-5 py-3.5 hidden md:table-cell text-xs text-slate-500">
                                    {{ $r['last_activity']?->diffForHumans() ?? '—' }}
                                    <span class="block text-[11px] text-slate-400">{{ __('Enrolled') }} {{ $r['enrolled_at']?->translatedFormat('d M Y') }}</span>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <a href="{{ route('chat.with', $r['user']) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-indigo-700 ring-1 ring-indigo-200 hover:bg-indigo-50">
                                        💬 {{ __('Message') }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-12 text-center text-sm text-slate-400">{{ request('q') ? __('No students found.') : __('No students have enrolled yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
