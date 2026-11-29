<x-app-layout>
    <x-slot name="title">{{ __('Profile') }}</x-slot>

    @php $u = auth()->user(); @endphp

    <!-- Profile banner -->
    <section class="relative overflow-hidden bg-gradient-to-br from-indigo-700 via-indigo-600 to-indigo-700 text-white">
        <div class="absolute inset-0 bg-grid"></div>
        <div class="relative max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex items-center gap-5">
            <x-avatar :user="$u" size="w-16 h-16 sm:w-20 sm:h-20 text-xl" tone="bg-white text-indigo-700" class="ring-4 ring-white/20" />
            <div class="min-w-0">
                <h1 class="text-2xl font-extrabold truncate">{{ $u->name }}</h1>
                <p class="text-sm text-indigo-200 truncate">{{ $u->email }}</p>
                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                    <span class="px-2 py-0.5 rounded-md bg-white/15 ring-1 ring-white/25 font-semibold">{{ __(ucfirst($u->role)) }}</span>
                    <span class="text-indigo-200">{{ __('Member since :date', ['date' => $u->created_at?->translatedFormat('M Y')]) }}</span>
                </div>
            </div>
        </div>
    </section>

    <div class="py-8 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6
                [&_section>header_h2]:text-base [&_section>header_h2]:font-bold [&_section>header_h2]:text-slate-900
                [&_section>header_p]:text-slate-500">
        <div class="p-6 sm:p-8 bg-white rounded-2xl ring-1 ring-slate-200">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="p-6 sm:p-8 bg-white rounded-2xl ring-1 ring-slate-200">
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <div class="p-6 sm:p-8 bg-white rounded-2xl ring-1 ring-rose-200">
            <div class="max-w-xl">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-app-layout>
