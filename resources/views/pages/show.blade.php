{{-- ទំព័រព័ត៌មាន៖ login ហើយ → បង្ហាញក្នុងទម្រង់ Sidebar (x-app-layout), ភ្ញៀវ → ទម្រង់សាធារណៈ --}}
@php
    $pillNav = 'px-3 py-1.5 rounded-full ring-1 ring-slate-200 bg-white text-sm text-slate-600 hover:ring-indigo-300 hover:text-indigo-600 transition';
@endphp

@auth
<x-app-layout>
    <x-slot name="title">{{ $title }}</x-slot>
    <x-slot name="header">
        <h2>{{ $title }}</h2>
        <p class="text-sm text-slate-500 mt-0.5">{{ $intro }}</p>
    </x-slot>

    <div class="px-4 sm:px-6 lg:px-8 pb-10 pt-2 space-y-6 max-w-4xl">
        <nav class="flex flex-wrap gap-2">
            @foreach($sections as $section)
                <a href="#{{ $section['id'] }}" class="{{ $pillNav }}">{{ $section['title'] }}</a>
            @endforeach
        </nav>

        @include('pages.partials.sections')
    </div>
</x-app-layout>
@else
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} — eLearn</title>
    @include('partials.head')
</head>
<body class="font-sans antialiased bg-slate-50 text-slate-800 min-h-screen flex flex-col">

    @include('partials.site-nav')

    <header class="bg-white border-b border-slate-200">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <h1 class="text-3xl font-extrabold text-slate-900">{{ $title }}</h1>
            <p class="mt-2 text-slate-500">{{ $intro }}</p>
            <nav class="mt-5 flex flex-wrap gap-2">
                @foreach($sections as $section)
                    <a href="#{{ $section['id'] }}" class="{{ $pillNav }}">{{ $section['title'] }}</a>
                @endforeach
            </nav>
        </div>
    </header>

    <main class="flex-1 w-full max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">
        @include('pages.partials.sections')
    </main>

    @include('partials.site-footer')
</body>
</html>
@endauth
