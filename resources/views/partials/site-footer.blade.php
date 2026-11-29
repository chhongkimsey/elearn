{{--
    Footer រួម — ពណ៌ស ស៊ីគ្នាជាមួយ Header
    $variant = 'full'    → ទំព័រសាធារណៈ (ទំព័រដើម ទំព័រវគ្គ...)៖ ៣ កូឡោន + Bottom bar
    $variant = 'minimal' → Dashboard / ទំព័រការងារ៖ ១ ជួរ
--}}
@php
    $variant = $variant ?? 'full';
    $year = date('Y');
    $social = array_filter(config('elearn.social', []));
    $socialIcons = [
        'facebook' => 'M22 12a10 10 0 10-11.56 9.88v-6.99H7.9V12h2.54V9.8c0-2.5 1.49-3.89 3.78-3.89 1.09 0 2.24.2 2.24.2v2.46h-1.26c-1.24 0-1.63.77-1.63 1.56V12h2.78l-.44 2.89h-2.34v6.99A10 10 0 0022 12z',
        'telegram' => 'M21.94 4.3a1 1 0 00-1.33-1.1L2.9 10.07a1 1 0 00.06 1.9l4.5 1.38 1.73 5.5a1 1 0 001.66.4l2.53-2.43 4.42 3.25a1 1 0 001.57-.6l2.57-15.17zM9.6 13.6l7.7-6.8-6.04 7.9-.23 2.67-1.43-3.77z',
        'youtube'  => 'M23.5 6.2a3 3 0 00-2.1-2.1C19.5 3.6 12 3.6 12 3.6s-7.5 0-9.4.5A3 3 0 00.5 6.2 31 31 0 000 12a31 31 0 00.5 5.8 3 3 0 002.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 002.1-2.1A31 31 0 0024 12a31 31 0 00-.5-5.8zM9.6 15.6V8.4l6.3 3.6-6.3 3.6z',
    ];
    $link = 'text-slate-500 hover:text-indigo-600 transition';
@endphp

<footer class="bg-white border-t border-slate-200 mt-auto">
    @if($variant === 'minimal')
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
            <p class="text-slate-400">© {{ $year }} eLearn. {{ __('All rights reserved.') }}</p>
            <nav class="flex items-center gap-1 sm:gap-2">
                <a href="{{ route('certificate.verify') }}" class="{{ $link }} px-2">{{ __('Verify Certificate') }}</a>
                <span class="text-slate-300">|</span>
                <a href="{{ route('home') }}#about" class="{{ $link }} px-2">{{ __('About') }}</a>
                <span class="text-slate-300">|</span>
                <a href="{{ route('pages.help') }}" class="{{ $link }} px-2">{{ __('Help') }}</a>
            </nav>
        </div>
    @else
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 pb-8">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-8">
                <!-- Brand -->
                <div class="col-span-2">
                    {{-- Logo៖ login ហើយ → My Learning, ភ្ញៀវ → ទំព័រដើម --}}
                    <a href="{{ auth()->check() ? route('student.dashboard') : route('home') }}" class="inline-flex items-center">
                        <x-app-logo />
                    </a>
                    <p class="mt-3 text-sm text-slate-500 max-w-sm leading-relaxed">{{ __('A bilingual (English / Khmer) learning platform: structured lessons, live discussion, quizzes and verifiable certificates — learn from anywhere.') }}</p>
                </div>

                <!-- Platform -->
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-900">{{ __('Platform') }}</p>
                    <ul class="mt-4 space-y-2.5 text-sm">
                        <li><a href="{{ route('home') }}#courses" class="{{ $link }}">{{ __('Browse Courses') }}</a></li>
                        <li><a href="{{ route('certificate.verify') }}" class="{{ $link }}">{{ __('Verify Certificate') }}</a></li>
                        <li><a href="{{ route('pages.help') }}#instructor" class="{{ $link }}">{{ __('Become an Instructor') }}</a></li>
                    </ul>
                </div>

                <!-- Support & Legal -->
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-900">{{ __('Support & Legal') }}</p>
                    <ul class="mt-4 space-y-2.5 text-sm">
                        <li><a href="{{ route('home') }}#about" class="{{ $link }}">{{ __('About Us') }}</a></li>
                        <li><a href="{{ route('pages.help') }}#contact" class="{{ $link }}">{{ __('Contact Support') }}</a></li>
                        <li><a href="{{ route('pages.privacy') }}" class="{{ $link }}">{{ __('Privacy Policy') }}</a></li>
                        <li><a href="{{ route('pages.terms') }}" class="{{ $link }}">{{ __('Terms of Service') }}</a></li>
                    </ul>
                </div>
            </div>

            <!-- Bottom bar -->
            <div class="mt-10 pt-6 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4">
                <p class="text-xs text-slate-400">© {{ $year }} eLearn. {{ __('All rights reserved.') }}</p>
                @if($social)
                    <div class="flex items-center gap-2">
                        @foreach($social as $network => $url)
                            <a href="{{ $url }}" target="_blank" rel="noopener" aria-label="{{ ucfirst($network) }}"
                               class="w-9 h-9 rounded-full bg-slate-100 text-slate-500 hover:bg-indigo-600 hover:text-white flex items-center justify-center transition">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="{{ $socialIcons[$network] ?? '' }}"/></svg>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif
</footer>
