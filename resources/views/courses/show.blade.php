@auth
    {{-- ក្រោយ login៖ រក្សា Sidebar layout --}}
    <x-app-layout>
        <x-slot name="title">{{ $course->title }}</x-slot>
        <div class="px-4 sm:px-6 lg:px-8 pb-10 pt-2">
            <div class="max-w-7xl mx-auto">
                @include('courses.partials.detail', ['inApp' => true])
            </div>
        </div>
    </x-app-layout>
@else
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $course->title }} — eLearn</title>
    @include('partials.head')
</head>
<body class="font-sans bg-slate-50 text-slate-800 min-h-screen flex flex-col antialiased">
    @include('partials.site-nav')

    <main class="flex-1 w-full">
        @include('courses.partials.detail')
    </main>

    @include('partials.site-footer')
</body>
</html>
@endauth
