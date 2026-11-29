<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@isset($heading){{ $heading }} — @endisset eLearn</title>

        @include('partials.head')
    </head>
    <body class="font-sans text-slate-900 antialiased bg-slate-50">
        @php
            $authFeatures = [
                ['title' => __('Video lessons'), 'text' => __('Structured lessons you can watch at your own pace.')],
                ['title' => __('Live discussion'), 'text' => __('Ask questions and chat with your instructors.')],
                ['title' => __('Certificates'), 'text' => __('Earn a verifiable PDF certificate when you finish.')],
            ];
        @endphp

        <div class="min-h-screen grid lg:grid-cols-[5fr_7fr] xl:grid-cols-2">

            <!-- ផ្នែកឆ្វេង៖ Brand (លាក់លើទូរស័ព្ទ) -->
            <aside class="hidden lg:flex sticky top-0 h-screen overflow-hidden bg-gradient-to-br from-indigo-700 via-indigo-600 to-indigo-700 text-white p-10 xl:p-12 flex-col justify-between">
                <div class="absolute inset-0 bg-grid opacity-60"></div>
                <div class="absolute -top-28 -left-28 w-96 h-96 bg-indigo-400/25 rounded-full blur-3xl"></div>
                <div class="absolute -bottom-24 -right-24 w-96 h-96 bg-indigo-300/20 rounded-full blur-3xl"></div>

                <a href="{{ route('home') }}" class="relative flex items-center">
                    <x-app-logo :on-dark="true" />
                </a>

                <div class="relative max-w-md space-y-8">
                    <div class="space-y-4">
                        <span class="inline-flex items-center gap-2 rounded-full bg-white/10 ring-1 ring-white/15 px-3.5 py-1 text-xs font-semibold text-white backdrop-blur-sm">
                            <span class="w-2 h-2 rounded-full bg-emerald-300 animate-pulse"></span>
                            {{ __('Start your learning journey') }}
                        </span>
                        <h2 class="text-4xl font-extrabold leading-tight text-white drop-shadow-sm">{{ __('Upgrade Your Skills with Real-World Courses') }}</h2>
                        <p class="text-white/90 leading-relaxed">{{ __('Learn through structured video lessons, quizzes and verified certificates.') }}</p>
                    </div>

                    <ul class="space-y-4">
                        @foreach($authFeatures as $f)
                            <li class="flex items-start gap-3.5">
                                <span class="mt-0.5 w-7 h-7 shrink-0 rounded-full bg-white/20 text-white flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </span>
                                <div>
                                    <p class="text-sm font-bold">{{ $f['title'] }}</p>
                                    <p class="text-sm text-white/90">{{ $f['text'] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="relative flex items-center justify-between text-xs text-white/90">
                    <span>© {{ date('Y') }} eLearn</span>
                    <span class="flex items-center gap-3">
                        <a href="{{ route('pages.privacy') }}" class="hover:text-white hover:underline">{{ __('Privacy') }}</a>
                        <a href="{{ route('pages.terms') }}" class="hover:text-white hover:underline">{{ __('Terms') }}</a>
                    </span>
                </div>
            </aside>

            <!-- ផ្នែកស្តាំ៖ Form -->
            <main class="flex flex-col min-w-0">
                <div class="flex items-center justify-between gap-3 p-4 sm:p-6">
                    <a href="{{ route('home') }}" class="lg:invisible flex items-center">
                        <x-app-logo />
                    </a>
                    <!-- ប្តូរភាសា — ទំហំដូច Navbar ទំព័រដើម (partials/site-nav) -->
                    <div class="flex items-center bg-slate-100 rounded-lg p-0.5 text-xs font-bold">
                        <a href="{{ route('lang.switch', 'en') }}" class="px-2 py-1 rounded-md transition focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 {{ app()->getLocale() === 'en' ? 'bg-white text-indigo-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">EN</a>
                        <a href="{{ route('lang.switch', 'km') }}" class="px-2 py-1 rounded-md transition focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 {{ app()->getLocale() === 'km' ? 'bg-white text-indigo-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">ខ្មែរ</a>
                    </div>
                </div>

                <div class="flex-1 flex items-start sm:items-center justify-center px-4 sm:px-6 pt-2 sm:pt-0 pb-10">
                    {{-- slot "wide" (ឧ. ទំព័រចុះឈ្មោះ ២ ជួរ) → ប្រអប់ធំជាង --}}
                    <div class="w-full {{ isset($wide) ? 'max-w-xl' : 'max-w-md' }}">
                        @isset($heading)
                            <div class="mb-6">
                                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $heading }}</h1>
                                @isset($subheading)
                                    <p class="mt-2 text-sm text-slate-500">{{ $subheading }}</p>
                                @endisset
                            </div>
                        @endisset

                        <div class="bg-white rounded-2xl ring-1 ring-slate-200 shadow-xl shadow-slate-200/50 p-6 sm:p-7">
                            {{ $slot }}
                        </div>

                        @isset($footer)
                            <p class="mt-6 text-center text-sm text-slate-500">{{ $footer }}</p>
                        @endisset
                    </div>
                </div>
            </main>
        </div>
    </body>
</html>
