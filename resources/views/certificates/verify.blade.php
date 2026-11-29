@auth
    {{-- ក្រោយ login៖ រក្សា Sidebar layout --}}
    <x-app-layout>
        <x-slot name="title">{{ __('Verify Certificate') }}</x-slot>
        <x-slot name="header">
            <h2>{{ __('Verify Certificate') }}</h2>
            <p class="text-sm text-slate-500 mt-0.5">{{ __('Enter the certificate ID printed on the certificate (e.g. CERT-A1B2C3D4E5) to check that it is authentic.') }}</p>
        </x-slot>

        <div class="px-4 sm:px-6 lg:px-8 pb-10 pt-2">
            <div class="max-w-2xl mx-auto space-y-4">
                <a href="{{ route('certificates.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-indigo-600 hover:underline">← {{ __('My Certificates') }}</a>
                @include('certificates.partials.verify-panel')
            </div>
        </div>
    </x-app-layout>
@else
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Verify Certificate') }} — eLearn</title>
    @include('partials.head')
</head>
<body class="font-sans antialiased bg-slate-50 text-slate-800 min-h-screen flex flex-col">

    @include('partials.site-nav')

    <main class="flex-1 w-full max-w-xl mx-auto px-4 py-12">
        <div class="text-center space-y-3 mb-8">
            <span class="w-14 h-14 mx-auto rounded-2xl bg-indigo-600 text-white flex items-center justify-center shadow-lg shadow-indigo-200">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ __('Verify Certificate') }}</h1>
            <p class="text-sm text-slate-500">{{ __('Enter the certificate ID printed on the certificate (e.g. CERT-A1B2C3D4E5) to check that it is authentic.') }}</p>
        </div>

        @include('certificates.partials.verify-panel')
    </main>

    @include('partials.site-footer')
</body>
</html>
@endauth
