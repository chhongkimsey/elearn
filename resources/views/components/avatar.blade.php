{{-- រូប Avatar របស់ user — បើគ្មានរូប បង្ហាញអក្សរកាត់ឈ្មោះ --}}
@props(['user' => null, 'size' => 'w-8 h-8 text-xs', 'tone' => 'bg-gradient-to-br from-indigo-500 to-indigo-700 text-white'])

@php
    $name = $user?->name ?? '?';
    $initials = collect(preg_split('/\s+/', trim($name)))->filter()->take(2)
        ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
@endphp

@if($user?->avatar)
    <img src="{{ asset('storage/' . $user->avatar) }}" alt="{{ $name }}" {{ $attributes->merge(['class' => "$size rounded-full object-cover shrink-0"]) }}>
@else
    <span {{ $attributes->merge(['class' => "$size $tone rounded-full font-bold flex items-center justify-center shrink-0"]) }}>{{ $initials }}</span>
@endif
