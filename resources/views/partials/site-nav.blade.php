{{-- Navbar រួមសម្រាប់គ្រប់ទំព័រ (ទំព័រដើម ទំព័រវគ្គ Dashboard ...) --}}
@php
    $navUser = auth()->user();

    $navLinks = [
        // login រួច → ទំព័រ Browse Courses (ទម្រង់ Sidebar); ភ្ញៀវ → បញ្ជីវគ្គលើទំព័រដើម
        ['label' => __('Courses'), 'href' => $navUser ? route('courses.index') : route('home') . '#courses', 'active' => request()->routeIs('home', 'courses.show', 'courses.index')],
    ];
    if ($navUser) {
        $navLinks[] = ['label' => __('My Learning'), 'href' => route('student.dashboard'), 'active' => request()->routeIs('student.*')];
        if ($navUser->role === 'teacher') {
            $navLinks[] = ['label' => __('Teaching'), 'href' => route('teacher.dashboard'), 'active' => request()->routeIs('teacher.*')];
        }
        if ($navUser->role === 'admin') {
            $navLinks[] = ['label' => __('Admin'), 'href' => route('admin.dashboard'), 'active' => request()->routeIs('admin.*')];
        }
    }
    $navLinks[] = ['label' => __('About'), 'href' => route('home') . '#about', 'active' => false];

    $linkBase = 'px-3 py-2 rounded-lg transition';
    $linkOn = 'text-indigo-600 bg-indigo-50';
    $linkOff = 'text-slate-600 hover:text-slate-900 hover:bg-slate-100';
@endphp

<header x-data="{ mobile: false }" class="bg-white/90 backdrop-blur border-b border-slate-200 sticky top-0 z-40">
    <div class="px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-6">
        <div class="flex items-center gap-8">
            {{-- Logo៖ login ហើយ → My Learning, ភ្ញៀវ → ទំព័រដើម --}}
            <a href="{{ auth()->check() ? route('student.dashboard') : route('home') }}" class="flex items-center">
                <x-app-logo />
            </a>

            <nav class="hidden md:flex items-center gap-1 text-sm font-semibold">
                @foreach($navLinks as $link)
                    <a href="{{ $link['href'] }}" class="{{ $linkBase }} {{ $link['active'] ? $linkOn : $linkOff }}">{{ $link['label'] }}</a>
                @endforeach
            </nav>
        </div>

        <div class="flex items-center gap-2 sm:gap-3">
            <!-- ប្តូរ Light / Dark -->
            <button type="button" x-data="{ dark: document.documentElement.classList.contains('dark') }"
                    @click="dark = !dark; window.applyTheme(dark ? 'dark' : 'light')"
                    :title="dark ? @js(__('Light mode')) : @js(__('Dark mode'))"
                    class="w-9 h-9 flex items-center justify-center rounded-full text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition">
                <svg x-show="!dark" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                <svg x-show="dark" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            </button>

            <div class="hidden sm:flex items-center bg-slate-100 rounded-lg p-0.5 text-xs font-bold">
                <a href="{{ route('lang.switch', 'en') }}" class="px-2 py-1 rounded-md transition {{ app()->getLocale() === 'en' ? 'bg-white text-indigo-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">EN</a>
                <a href="{{ route('lang.switch', 'km') }}" class="px-2 py-1 rounded-md transition {{ app()->getLocale() === 'km' ? 'bg-white text-indigo-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">ខ្មែរ</a>
            </div>

            @auth
                @php
                    $navUnread = $navUser->unreadNotifications()->latest()->take(6)->get();
                    $navUnreadCount = $navUser->unreadNotifications()->count();
                    $navUnreadMessages = $navUser->unreadMessagesCount();
                @endphp

                <!-- Messages (Chat) -->
                <a href="{{ route('chat.index') }}" title="{{ __('Messages') }}"
                   class="relative w-9 h-9 flex items-center justify-center rounded-full transition {{ request()->routeIs('chat.*') ? 'text-indigo-600 bg-indigo-50' : 'text-slate-500 hover:text-slate-800 hover:bg-slate-100' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                    <span id="nav-message-badge" data-count="{{ $navUnreadMessages }}"
                          class="{{ $navUnreadMessages ? '' : 'hidden' }} absolute top-1 right-1 min-w-[16px] h-4 px-1 flex items-center justify-center text-[10px] font-bold bg-indigo-600 text-white rounded-full ring-2 ring-white">{{ $navUnreadMessages }}</span>
                </a>

                @include('partials.user-menu')
            @else
                <a href="{{ route('login') }}" class="hidden sm:inline-block px-3 py-2 text-sm font-semibold text-slate-700 hover:text-indigo-600">{{ __('Log in') }}</a>
                <a href="{{ route('register') }}" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-semibold shadow-sm transition">{{ __('Get Started') }}</a>
            @endauth

            <button @click="mobile = !mobile" class="md:hidden w-9 h-9 flex items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100" aria-label="Menu">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
    </div>

    <!-- Mobile menu -->
    <div x-show="mobile" x-cloak x-transition class="md:hidden border-t border-slate-200 bg-white px-4 py-3 space-y-1 text-sm font-semibold">
        @foreach($navLinks as $link)
            <a href="{{ $link['href'] }}" @click="mobile = false" class="block {{ $linkBase }} {{ $link['active'] ? $linkOn : $linkOff }}">{{ $link['label'] }}</a>
        @endforeach
        @auth
            <a href="{{ route('chat.index') }}" class="block {{ $linkBase }} {{ request()->routeIs('chat.*') ? $linkOn : $linkOff }}">{{ __('Messages') }}</a>
            <a href="{{ route('settings') }}" class="block {{ $linkBase }} {{ request()->routeIs('settings') ? $linkOn : $linkOff }}">{{ __('Settings') }}</a>
        @endauth
        @guest
            <a href="{{ route('login') }}" class="block {{ $linkBase }} {{ $linkOff }}">{{ __('Log in') }}</a>
        @endguest
        <div class="flex gap-2 px-3 pt-2">
            <a href="{{ route('lang.switch', 'en') }}" class="text-xs {{ app()->getLocale() === 'en' ? 'text-indigo-600' : 'text-slate-500' }}">EN</a>
            <span class="text-slate-300">|</span>
            <a href="{{ route('lang.switch', 'km') }}" class="text-xs {{ app()->getLocale() === 'km' ? 'text-indigo-600' : 'text-slate-500' }}">ខ្មែរ</a>
        </div>
    </div>
</header>

@include('partials.message-badge-script')
