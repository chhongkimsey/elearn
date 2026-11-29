@props(['messages'])

{{-- សារកំហុសក្រោមប្រអប់ — មាន icon និងពណ៌ក្រហមច្បាស់ --}}
@if ($messages)
    <ul {{ $attributes->merge(['class' => 'text-xs font-medium text-red-600 space-y-1']) }} role="alert">
        @foreach ((array) $messages as $message)
            <li class="flex items-start gap-1">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                <span>{{ $message }}</span>
            </li>
        @endforeach
    </ul>
@endif
