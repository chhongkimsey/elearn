{{-- ប្រអប់ផ្ទៀងផ្ទាត់វិញ្ញាបនបត្រ + លទ្ធផល (ប្រើក្នុងទំព័រសាធារណៈ និងទំព័រក្រោយ login) --}}
@php $code = $code ?? ''; $verifiedData = $verifiedData ?? null; $notFound = $notFound ?? false; @endphp
<div class="bg-white rounded-2xl ring-1 ring-slate-200 shadow-sm p-6 sm:p-8 space-y-6">
    <form action="{{ route('certificate.verify') }}" method="GET">
        <div class="flex items-center bg-white rounded-xl ring-1 ring-slate-300 p-1.5 focus-within:ring-2 focus-within:ring-indigo-500 transition">
            <input type="text" name="code" value="{{ $code }}" placeholder="CERT-XXXXXXXXXX" required autofocus
                   class="flex-1 min-w-0 border-0 bg-transparent px-3 py-2 text-sm uppercase font-mono tracking-wider focus:ring-0">
            <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shrink-0">{{ __('Verify') }}</button>
        </div>
    </form>

    @if($verifiedData)
        <div class="rounded-2xl ring-1 ring-emerald-200 overflow-hidden">
            <div class="px-5 py-4 bg-emerald-50 flex items-center gap-3">
                <span class="w-9 h-9 rounded-full bg-emerald-600 text-white flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                </span>
                <div>
                    <p class="font-bold text-emerald-800">{{ __('Valid certificate') }}</p>
                    <p class="text-xs text-emerald-700">{{ __('This certificate was issued by eLearn.') }}</p>
                </div>
            </div>
            <dl class="divide-y divide-slate-100 text-sm">
                @foreach(array_filter([
                    [__('Certificate ID'), $verifiedData['code'], 'font-mono'],
                    [__('Student'), $verifiedData['student_name'], ''],
                    [__('Course'), $verifiedData['course_title'], 'text-indigo-700'],
                    [__('Instructor'), $verifiedData['teacher_name'], ''],
                    [__('Issued on'), $verifiedData['issued_date'], ''],
                    $verifiedData['score'] !== null ? [__('Final quiz score'), $verifiedData['score'] . '%', 'text-emerald-700'] : null,
                ]) as [$label, $value, $tone])
                    <div class="px-5 py-3 flex justify-between gap-4">
                        <dt class="text-slate-500">{{ $label }}</dt>
                        <dd class="font-semibold text-slate-900 text-right {{ $tone }}">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    @elseif($notFound)
        <div class="p-5 rounded-2xl bg-rose-50 ring-1 ring-rose-200 flex items-start gap-3">
            <span class="w-9 h-9 rounded-full bg-rose-600 text-white flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </span>
            <div>
                <p class="font-bold text-rose-800">{{ __('Certificate not found') }}</p>
                <p class="text-sm text-rose-700">{{ __('No completed record matches ":code". Check the code and try again.', ['code' => $code]) }}</p>
            </div>
        </div>
    @endif
</div>
