{{-- Top bar ក្រោយ login៖ ចំណងជើងទំព័រ (ខាងឆ្វេង) + ស្វែងរក Theme ភាសា 🔔 Avatar (ខាងស្តាំ) --}}
<header class="sticky top-0 z-30 bg-slate-50/90 backdrop-blur">
    <div class="px-4 sm:px-6 lg:px-8 min-h-[4.5rem] py-3 flex flex-wrap items-center gap-x-4 gap-y-3">

        <!-- បើក Sidebar (ទូរស័ព្ទ / tablet) -->
        <button type="button" @click="side = true" class="lg:hidden w-10 h-10 -ml-1 flex items-center justify-center rounded-xl text-slate-600 hover:bg-white" aria-label="{{ __('Menu') }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>

        <!-- ចំណងជើងទំព័រ -->
        <div class="flex-1 min-w-0 order-last xl:order-none basis-full xl:basis-auto [&_h2]:text-xl [&_h2]:sm:text-2xl [&_h2]:font-extrabold [&_h2]:text-slate-900 dark:[&_h2]:text-slate-100">
            @if(isset($header))
                {{ $header }}
            @elseif(isset($title))
                <h2 class="truncate">{{ $title }}</h2>
            @endif
        </div>

        <!-- ឧបករណ៍ខាងស្តាំ -->
        <div class="flex items-center gap-1.5 sm:gap-2 ml-auto">
            <!-- ស្វែងរកវគ្គ -->
            <form action="{{ route('courses.index') }}" method="GET" x-data="{ open: false }" class="relative flex items-center">
                <input x-show="open" x-cloak x-transition.opacity x-ref="q" type="search" name="search" placeholder="{{ __('Search courses...') }}"
                       @keydown.escape="open = false"
                       class="w-40 sm:w-56 mr-1 rounded-full border-slate-200 bg-white text-sm py-2 focus:border-indigo-500 focus:ring-indigo-500">
                <button type="button" @click="if (open && $refs.q.value) { $el.closest('form').submit() } else { open = !open; $nextTick(() => $refs.q?.focus()) }"
                        title="{{ __('Search') }}"
                        class="w-10 h-10 flex items-center justify-center rounded-full bg-white ring-1 ring-slate-200 text-slate-600 hover:text-slate-900 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
                </button>
            </form>

            <!-- Light / Dark -->
            <button type="button" x-data="{ dark: document.documentElement.classList.contains('dark') }"
                    @click="dark = !dark; window.applyTheme(dark ? 'dark' : 'light')"
                    :title="dark ? @js(__('Light mode')) : @js(__('Dark mode'))"
                    class="w-10 h-10 flex items-center justify-center rounded-full bg-white ring-1 ring-slate-200 text-slate-600 hover:text-slate-900 transition">
                <svg x-show="!dark" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                <svg x-show="dark" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            </button>

            <!-- ភាសា -->
            <div class="hidden sm:flex items-center bg-white ring-1 ring-slate-200 rounded-full p-1 text-xs font-bold">
                <a href="{{ route('lang.switch', 'en') }}" class="px-2.5 py-1 rounded-full transition {{ app()->getLocale() === 'en' ? 'bg-indigo-600 text-white' : 'text-slate-500 hover:text-slate-800' }}">EN</a>
                <a href="{{ route('lang.switch', 'km') }}" class="px-2.5 py-1 rounded-full transition {{ app()->getLocale() === 'km' ? 'bg-indigo-600 text-white' : 'text-slate-500 hover:text-slate-800' }}">ខ្មែរ</a>
            </div>

            <!-- 🔔 + Avatar -->
            <div class="flex items-center gap-1.5 sm:gap-2 [&>div>button:first-child]:w-10 [&>div>button:first-child]:h-10">
                @include('partials.user-menu')
            </div>
        </div>
    </div>
</header>
