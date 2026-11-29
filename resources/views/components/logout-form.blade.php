{{-- ប៊ូតុង Log Out ដែលសួរបញ្ជាក់មុន (មិន logout ភ្លាមៗ)
     ប្រើ៖ <x-logout-form class="..."> មាតិកាប៊ូតុង </x-logout-form> --}}
@props(['formClass' => ''])
@php $titleId = 'logout-title-' . uniqid(); @endphp

<form method="POST" action="{{ route('logout') }}" class="{{ $formClass }}" x-data="{ ask: false }" x-ref="logoutForm">
    @csrf
    <button type="button" @click="ask = true" {{ $attributes }}>{{ $slot }}</button>

    {{-- ផ្ទាំងបញ្ជាក់ (teleport ទៅ body កុំឱ្យជាប់ក្នុង sidebar / dropdown) --}}
    <template x-teleport="body">
        <div x-show="ask" x-cloak @keydown.escape.window="ask = false"
             class="fixed inset-0 z-[100] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="{{ $titleId }}">
            <div x-show="ask" x-transition.opacity class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="ask = false"></div>

            <div x-show="ask" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                 class="relative w-full max-w-sm bg-white rounded-2xl shadow-2xl ring-1 ring-slate-200 p-6 text-center">
                <span class="mx-auto w-12 h-12 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                </span>
                <h3 id="{{ $titleId }}" class="mt-4 text-lg font-extrabold text-slate-900">{{ __('Log out?') }}</h3>
                <p class="mt-1 text-sm text-slate-500">{{ __('Are you sure you want to log out of your account?') }}</p>

                <div class="mt-6 grid grid-cols-2 gap-3">
                    <button type="button" @click="ask = false" x-init="$watch('ask', v => v && $nextTick(() => $el.focus()))"
                            class="px-4 py-2.5 rounded-xl ring-1 ring-slate-200 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                        {{ __('Cancel') }}
                    </button>
                    <button type="button" @click="$refs.logoutForm.submit()"
                            class="px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-sm font-semibold text-white shadow-sm transition">
                        {{ __('Yes, log out') }}
                    </button>
                </div>
            </div>
        </div>
    </template>
</form>
