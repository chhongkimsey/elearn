<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        {{-- slot $title ត្រូវបាន escape រួចហើយ — កុំ escape ម្តងទៀត (ជៀសវាង &amp;amp;) --}}
        <title>@isset($title){{ $title }} — @endisset eLearn</title>

        @include('partials.head')
    </head>
    <body class="font-sans antialiased bg-slate-50 text-slate-800">
        {{-- ទម្រង់ក្រោយ login៖ Sidebar ខាងឆ្វេង + Top bar + មាតិកា --}}
        <div x-data="{ side: false }" @keydown.escape.window="side = false" class="min-h-screen lg:flex">
            @include('partials.app-sidebar')

            <div class="flex-1 min-w-0 flex flex-col min-h-screen">
                @include('partials.app-topbar')

                <main class="flex-1">
                    {{ $slot }}
                </main>

                @include('partials.site-footer', ['variant' => 'minimal'])
            </div>
        </div>

        @include('partials.message-badge-script')
        {{-- សារជូនដំណឹង (Toast) + ផ្ទាំងបញ្ជាក់រួម --}}
        @include('partials.toast')
        @include('partials.confirm-dialog')
    </body>
</html>
