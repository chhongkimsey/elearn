{{-- ផ្ទាំងបញ្ជាក់រួម (ជំនួស confirm() របស់ browser)
     ប្រើ៖ <form data-confirm="សារ" data-confirm-title="..." data-confirm-ok="Delete" data-confirm-tone="danger|primary">
     ឬ <a data-confirm="..."> / <button data-confirm="...">  — មើល resources/js/app.js --}}
<div x-data
     x-init="$store.confirm.defaults = { title: @js(__('Are you sure?')), ok: @js(__('Confirm')), cancel: @js(__('Cancel')) }"
     x-show="$store.confirm.open" x-cloak
     @keydown.escape.window="$store.confirm.answer(false)"
     class="fixed inset-0 z-[110] flex items-center justify-center p-4" role="alertdialog" aria-modal="true" aria-labelledby="confirm-title" aria-describedby="confirm-text">

    <div x-show="$store.confirm.open" x-transition.opacity class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="$store.confirm.answer(false)"></div>

    <div x-show="$store.confirm.open"
         x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
         class="relative w-full max-w-sm bg-white rounded-2xl shadow-2xl ring-1 ring-slate-200 p-6 text-center">

        {{-- Icon៖ ក្រហម (លុប/គ្រោះថ្នាក់) ឬ Teal (សកម្មភាពធម្មតា) --}}
        <span class="mx-auto w-12 h-12 rounded-full flex items-center justify-center"
              :class="$store.confirm.tone === 'danger' ? 'bg-rose-50 text-rose-600' : 'bg-indigo-50 text-indigo-600'">
            <svg x-show="$store.confirm.tone === 'danger'" class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            <svg x-show="$store.confirm.tone !== 'danger'" class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </span>

        <h3 id="confirm-title" class="mt-4 text-lg font-extrabold text-slate-900" x-text="$store.confirm.title"></h3>
        <p id="confirm-text" class="mt-1 text-sm text-slate-500 leading-relaxed" x-text="$store.confirm.text"></p>

        <div class="mt-6 grid grid-cols-2 gap-3">
            <button type="button" x-ref="cancelBtn" @click="$store.confirm.answer(false)"
                    x-effect="$store.confirm.open && $nextTick(() => $refs.cancelBtn.focus())"
                    class="px-4 py-2.5 rounded-xl ring-1 ring-slate-200 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition"
                    x-text="$store.confirm.cancel"></button>
            <button type="button" @click="$store.confirm.answer(true)"
                    class="px-4 py-2.5 rounded-xl text-sm font-semibold text-white shadow-sm transition"
                    :class="$store.confirm.tone === 'danger' ? 'bg-rose-600 hover:bg-rose-700' : 'bg-indigo-600 hover:bg-indigo-700'"
                    x-text="$store.confirm.ok"></button>
        </div>
    </div>
</div>
