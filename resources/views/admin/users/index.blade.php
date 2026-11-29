<x-app-layout>
    <x-slot name="title">{{ __('Users') }}</x-slot>
    <x-slot name="header">
        <a href="{{ route('admin.dashboard') }}" class="text-xs font-semibold text-indigo-600 hover:underline">← {{ __('Admin Dashboard') }}</a>
        <h2 class="mt-0.5">{{ __('Users') }}</h2>
    </x-slot>

    @php
        $roleBadge = fn ($role) => match ($role) {
            'admin'   => 'bg-rose-50 text-rose-700 ring-rose-600/20',
            'teacher' => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            default   => 'bg-slate-50 text-slate-600 ring-slate-500/20',
        };
        $tabs = ['' => __('All'), 'student' => __('Students'), 'teacher' => __('Teachers'), 'admin' => __('Admins')];
        $tabCount = fn ($key) => $key === '' ? $roleCounts->sum() : ($roleCounts[$key] ?? 0);
    @endphp

    <div class="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">

        <!-- Filter -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex bg-white ring-1 ring-slate-200 rounded-xl p-1 text-sm font-semibold overflow-x-auto scrollbar-none">
                @foreach($tabs as $key => $label)
                    <a href="{{ route('admin.users.index', array_filter(['role' => $key, 'q' => request('q')])) }}"
                       class="px-3.5 py-1.5 rounded-lg whitespace-nowrap transition {{ (string) request('role') === (string) $key ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                        {{ $label }} <span class="opacity-70">{{ $tabCount($key) }}</span>
                    </a>
                @endforeach
            </div>
            <form method="GET" class="relative md:w-80">
                @if(request('role'))<input type="hidden" name="role" value="{{ request('role') }}">@endif
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Search name or email...') }}"
                       class="w-full pl-9 rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </form>
        </div>

        <!-- Table -->
        <div class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs font-semibold uppercase tracking-wider">
                        <tr>
                            <th class="px-5 py-3">{{ __('User') }}</th>
                            <th class="px-5 py-3">{{ __('Role') }}</th>
                            <th class="px-5 py-3 hidden md:table-cell">{{ __('Activity') }}</th>
                            <th class="px-5 py-3 hidden lg:table-cell">{{ __('Joined') }}</th>
                            <th class="px-5 py-3">{{ __('Status') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('Change role') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($users as $u)
                            @php $isMe = $u->is(auth()->user()); @endphp
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <x-avatar :user="$u" size="w-9 h-9 text-xs" tone="bg-slate-200 text-slate-600" />
                                        <div class="min-w-0">
                                            <p class="font-semibold text-slate-900 truncate">{{ $u->name }} @if($isMe)<span class="text-xs font-normal text-slate-400">({{ __('you') }})</span>@endif</p>
                                            <p class="text-xs text-slate-500 truncate">{{ $u->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="text-xs font-semibold px-2 py-1 rounded-md ring-1 ring-inset {{ $roleBadge($u->role) }}">{{ __(ucfirst($u->role)) }}</span>
                                </td>
                                <td class="px-5 py-3.5 hidden md:table-cell text-xs text-slate-500">
                                    @if($u->role === 'teacher'){{ trans_choice(':count course|:count courses', $u->courses_count, ['count' => $u->courses_count]) }} • @endif
                                    {{ trans_choice(':count enrollment|:count enrollments', $u->enrollments_count, ['count' => $u->enrollments_count]) }}
                                </td>
                                <td class="px-5 py-3.5 hidden lg:table-cell text-xs text-slate-500">{{ $u->created_at?->translatedFormat('d M Y') }}</td>
                                <td class="px-5 py-3.5">
                                    @if($isMe)
                                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2 py-1 rounded-md bg-emerald-50 text-emerald-700"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>{{ __('Active') }}</span>
                                    @else
                                        <form action="{{ route('admin.users.toggleActive', $u->id) }}" method="POST"
                                              @if($u->is_active) data-confirm="{{ __('Deactivate :name? They will not be able to log in.', ['name' => $u->name]) }}" data-confirm-ok="{{ __('Deactivate') }}" @endif>
                                            @csrf @method('PATCH')
                                            <button class="inline-flex items-center gap-1.5 text-xs font-semibold px-2 py-1 rounded-md transition {{ $u->is_active ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-slate-100 text-slate-500 hover:bg-slate-200' }}"
                                                    title="{{ $u->is_active ? __('Click to deactivate') : __('Click to activate') }}">
                                                <span class="w-1.5 h-1.5 rounded-full {{ $u->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                                {{ $u->is_active ? __('Active') : __('Inactive') }}
                                            </button>
                                        </form>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    @if($isMe)
                                        <span class="text-xs text-slate-400">—</span>
                                    @else
                                        <form action="{{ route('admin.users.updateRole', $u->id) }}" method="POST" class="inline-flex gap-2 items-center"
                                              x-data="{ role: '{{ $u->role }}' }">
                                            @csrf
                                            @method('PATCH')
                                            <select name="role" x-model="role" class="text-xs rounded-lg border-slate-300 py-1.5 focus:border-indigo-500 focus:ring-indigo-500">
                                                @foreach(['student', 'teacher', 'admin'] as $r)
                                                    <option value="{{ $r }}">{{ __(ucfirst($r)) }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" x-show="role !== '{{ $u->role }}'" x-cloak class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-semibold">{{ __('Save') }}</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-12 text-center text-sm text-slate-400">{{ __('No users found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($users->hasPages())
                <div class="px-5 py-4 border-t border-slate-100">{{ $users->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
