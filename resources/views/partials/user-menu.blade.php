{{-- 🔔 ការជូនដំណឹង + Avatar menu (ប្រើក្នុង Navbar សាធារណៈ និង Top bar ក្រោយ login) --}}
@php
    $navUser = auth()->user();
    $navUnread = $navUser->unreadNotifications()->latest()->take(6)->get();
    $navUnreadCount = $navUser->unreadNotifications()->count();
@endphp
    <!-- Notifications -->
    <div class="relative" x-data="{ open: false }">
        <button @click="open = !open" type="button" title="{{ __('Notifications') }}"
                class="relative w-9 h-9 flex items-center justify-center rounded-full text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
            @if($navUnreadCount > 0)
                <span class="absolute top-1 right-1 min-w-[16px] h-4 px-1 flex items-center justify-center text-[10px] font-bold bg-rose-500 text-white rounded-full ring-2 ring-white">{{ $navUnreadCount }}</span>
            @endif
        </button>
        <div x-show="open" x-cloak @click.away="open = false" x-transition
             class="absolute right-0 mt-2 w-80 bg-white rounded-2xl shadow-xl ring-1 ring-slate-200 overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                <p class="text-sm font-bold text-slate-900">{{ __('Notifications') }}</p>
                @if($navUnreadCount > 0)
                    <form action="{{ route('notifications.readAll') }}" method="POST">
                        @csrf
                        <button class="text-xs font-semibold text-indigo-600 hover:underline">{{ __('Mark all read') }}</button>
                    </form>
                @endif
            </div>
            <div class="max-h-80 overflow-y-auto divide-y divide-slate-100">
                @forelse($navUnread as $notif)
                    <a href="{{ $notif->data['url'] ?? '#' }}" class="flex gap-3 px-4 py-3 hover:bg-slate-50">
                        <span class="w-8 h-8 rounded-full bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0 text-sm">{{ ['quiz' => '📝', 'quiz_result' => '📊', 'lesson' => '📚', 'course' => '🚀', 'enroll' => '👋', 'review' => '🕑'][$notif->data['type'] ?? ''] ?? '💬' }}</span>
                        <span class="min-w-0">
                            <span class="block text-xs font-medium text-slate-800">{{ $notif->data['message'] ?? __('New course activity') }}</span>
                            <span class="block text-[11px] text-slate-400 mt-0.5">{{ $notif->created_at->diffForHumans() }}</span>
                        </span>
                    </a>
                @empty
                    <p class="px-4 py-8 text-center text-xs text-slate-400">{{ __('You are all caught up.') }}</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Avatar menu -->
    <div class="relative" x-data="{ open: false }">
        <button @click="open = !open" type="button" class="flex items-center gap-2 rounded-full p-0.5 sm:pr-2 hover:bg-slate-100 transition">
            <x-avatar :user="$navUser" />
            <svg class="hidden sm:block w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <div x-show="open" x-cloak @click.away="open = false" x-transition
             class="absolute right-0 mt-2 w-56 bg-white rounded-2xl shadow-xl ring-1 ring-slate-200 overflow-hidden text-sm">
            <div class="px-4 py-3 border-b border-slate-100">
                <p class="font-bold text-slate-900 truncate">{{ $navUser->name }}</p>
                <p class="text-xs text-slate-500 truncate">{{ $navUser->email }}</p>
            </div>
            <a href="{{ route('dashboard') }}" class="block px-4 py-2.5 text-slate-700 hover:bg-slate-50">{{ __('Dashboard') }}</a>
            <a href="{{ route('student.dashboard') }}" class="block px-4 py-2.5 text-slate-700 hover:bg-slate-50">{{ __('My Learning') }}</a>
            <a href="{{ route('settings') }}" class="block px-4 py-2.5 text-slate-700 hover:bg-slate-50">{{ __('Settings') }}</a>
            <x-logout-form form-class="border-t border-slate-100" class="w-full text-left px-4 py-2.5 text-rose-600 hover:bg-rose-50">{{ __('Log Out') }}</x-logout-form>
        </div>
    </div>
