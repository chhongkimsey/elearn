{{--
    Sidebar ខាងឆ្វេង សម្រាប់ទំព័រក្រោយ login (រចនាតាមលំនាំ Dashboard ដែលមាន Sidebar + Top bar)
    ម៉ឺនុយប្រែប្រួលតាម role
--}}
@php
    $me = auth()->user();
    $unreadMessages = $me->unreadMessagesCount();

    // [ចំណងជើង, route, លំនាំ route សកម្ម, icon path, badge]
    $icons = [
        'home'     => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
        'learn'    => 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422A12.083 12.083 0 0118.82 17.5L12 21l-6.82-3.5a12.083 12.083 0 01.66-6.922L12 14z',
        'browse'   => 'M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z',
        'teach'    => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
        'plus'     => 'M12 4v16m8-8H4',
        'chat'     => 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z',
        'cert'     => 'M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z',
        'chart'    => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
        'users'    => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
        'tag'      => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z',
        'list'     => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
        'settings' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z',
        'help'     => 'M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'logout'   => 'M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1',
    ];

    $groups = [
        ['title' => null, 'items' => [
            [__('My Learning'), route('student.dashboard'), 'student.*', 'learn', null],
            [__('Browse Courses'), route('courses.index'), ['courses.index', 'courses.show'], 'browse', null],
            [__('Messages'), route('chat.index'), 'chat.*', 'chat', $unreadMessages],
            [__('Certificates'), route('certificates.index'), ['certificates.index', 'certificate.verify'], 'cert', null],
        ]],
    ];
    if ($me->role === 'teacher') {
        $groups[] = ['title' => __('Teaching'), 'items' => [
            [__('Teacher Studio'), route('teacher.dashboard'), ['teacher.dashboard', 'teacher.courses.index', 'teacher.courses.edit', 'teacher.courses.students', 'teacher.quiz.*'], 'teach', null],
            [__('Create Course'), route('teacher.courses.create'), 'teacher.courses.create', 'plus', null],
        ]];
    }
    if ($me->role === 'admin') {
        $groups[] = ['title' => __('Admin'), 'items' => [
            [__('Dashboard'), route('admin.dashboard'), 'admin.dashboard', 'chart', null],
            [__('Users'), route('admin.users.index'), 'admin.users.*', 'users', null],
            [__('Courses'), route('admin.courses.index'), 'admin.courses.*', 'teach', null],
            [__('Categories'), route('admin.categories.index'), 'admin.categories.*', 'tag', null],
            [__('Enrollments'), route('admin.enrollments.index'), 'admin.enrollments.*', 'list', null],
        ]];
    }

    $isActive = fn ($pattern) => $pattern && request()->routeIs(...(array) $pattern);
    $itemBase = 'group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition';
@endphp

<aside :class="side ? 'translate-x-0' : '-translate-x-full'"
       class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-slate-200 flex flex-col transform transition-transform duration-200 -translate-x-full lg:translate-x-0 lg:sticky lg:top-0 lg:h-screen lg:z-auto">

    <!-- Logo -->
    <div class="h-[4.5rem] px-6 flex items-center justify-between shrink-0">
        {{-- Logo៖ login ហើយ → My Learning, ភ្ញៀវ → ទំព័រដើម --}}
        <a href="{{ auth()->check() ? route('student.dashboard') : route('home') }}" class="flex items-center">
            <x-app-logo />
        </a>
        <button type="button" @click="side = false" class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:bg-slate-100" aria-label="{{ __('Close') }}">✕</button>
    </div>

    <!-- ម៉ឺនុយ -->
    <nav class="flex-1 overflow-y-auto px-4 py-2 space-y-6">
        @foreach($groups as $group)
            <div class="space-y-1">
                @if($group['title'])
                    <p class="px-3 pb-1 text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ $group['title'] }}</p>
                @endif
                @foreach($group['items'] as [$label, $href, $pattern, $icon, $badge])
                    @php $on = $isActive($pattern); @endphp
                    <a href="{{ $href }}"
                       class="{{ $itemBase }} {{ $on ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <svg class="w-5 h-5 shrink-0 {{ $on ? 'text-indigo-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons[$icon] }}"/></svg>
                        <span class="flex-1 truncate">{{ $label }}</span>
                        @if($icon === 'chat')
                            <span id="nav-message-badge" data-count="{{ $badge }}"
                                  class="{{ $badge ? '' : 'hidden' }} min-w-[22px] h-[22px] px-1.5 rounded-full bg-indigo-100 text-indigo-700 text-[11px] font-bold flex items-center justify-center">{{ $badge }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        @endforeach
    </nav>

    <!-- ខាងក្រោម -->
    <div class="px-4 py-4 border-t border-slate-100 space-y-1 shrink-0">
        <a href="{{ route('settings') }}" class="{{ $itemBase }} {{ request()->routeIs('settings') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('settings') ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['settings'] }}"/></svg>
            {{ __('Settings') }}
        </a>
        <a href="{{ route('pages.help') }}" class="{{ $itemBase }} {{ request()->routeIs('pages.help') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('pages.help') ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['help'] }}"/></svg>
            {{ __('Help') }}
        </a>
        <x-logout-form class="w-full {{ $itemBase }} text-rose-600 hover:bg-rose-50">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['logout'] }}"/></svg>
            {{ __('Log Out') }}
        </x-logout-form>
    </div>
</aside>

<!-- ផ្ទៃងងឹតពីក្រោយ sidebar (ទូរស័ព្ទ) -->
<div x-show="side" x-cloak x-transition.opacity @click="side = false" class="fixed inset-0 z-40 bg-slate-900/40 lg:hidden"></div>
