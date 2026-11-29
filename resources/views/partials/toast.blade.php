{{-- Toast៖ ផ្ទាំងដំណឹងតូចនៅជ្រុងស្តាំខាងលើ (បាត់ឯងក្រោយ ៤ វិនាទី)
     បង្ហាញ session('success') / session('error') ហើយ JS អាចហៅ window.toast('សារ', 'success'|'error') --}}
<div x-data
     x-init="@if(session('success')) $store.toast.push(@js(session('success')), 'success'); @endif
             @if(session('error')) $store.toast.push(@js(session('error')), 'error'); @endif"
     class="fixed top-4 right-4 z-[120] flex flex-col items-end gap-2 w-[calc(100%-2rem)] sm:w-auto pointer-events-none" aria-live="polite">
    <template x-for="t in $store.toast.items" :key="t.id">
        <div x-show="t.show"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-x-6" x-transition:enter-end="opacity-100 translate-x-0"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             class="pointer-events-auto w-full sm:w-80 flex items-start gap-3 p-3.5 pr-3 rounded-xl bg-white shadow-lg ring-1 ring-slate-200">
            <span class="w-7 h-7 rounded-full flex items-center justify-center shrink-0"
                  :class="t.type === 'error' ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-600'">
                <svg x-show="t.type !== 'error'" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                <svg x-show="t.type === 'error'" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01"/></svg>
            </span>
            <p class="flex-1 text-sm font-medium text-slate-800 pt-1" x-text="t.message"></p>
            <button type="button" @click="$store.toast.dismiss(t.id)" class="p-1 text-slate-400 hover:text-slate-700" aria-label="{{ __('Close') }}">✕</button>
        </div>
    </template>
</div>
