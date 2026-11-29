{{-- ប៊ូតុងប្តូរលំដាប់ ▲ ▼ (ប្រើសម្រាប់ជំពូក និងមេរៀន) --}}
@foreach(['up' => 'M5 15l7-7 7 7', 'down' => 'M19 9l-7 7-7-7'] as $direction => $icon)
    @php $disabled = ($direction === 'up' && $first) || ($direction === 'down' && $last); @endphp
    <form action="{{ $route }}" method="POST">
        @csrf
        <input type="hidden" name="direction" value="{{ $direction }}">
        <button type="submit" @disabled($disabled)
                class="p-1.5 rounded-lg text-slate-400 hover:text-indigo-600 hover:bg-white disabled:opacity-30 disabled:hover:bg-transparent disabled:hover:text-slate-400"
                title="{{ $direction === 'up' ? __('Move up') : __('Move down') }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
        </button>
    </form>
@endforeach
