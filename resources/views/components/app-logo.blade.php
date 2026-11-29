{{-- ឡូហ្គោ eLearn
     Light mode៖ រូបពេញ (public/images/logo.png — មួក + សៀវភៅ + "eLearn")
     Dark mode៖ អក្សរ "Learn" ពណ៌ខៀវចាស់មើលមិនឃើញលើផ្ទៃងងឹត → រូបសញ្ញា (logo-icon.png មិន crop) + ពាក្យ "eLearn" ជាអក្សរពិត
     onDark៖ true = លើផ្ទៃពណ៌ចាស់ (ឧ. ផ្ទាំង teal ទំព័រ Login) → រូបពេញក្នុងប្រអប់ស --}}
@props(['onDark' => false])

<span {{ $attributes->merge(['class' => 'inline-flex items-center shrink-0 select-none']) }} aria-label="eLearn">
    @if($onDark)
        <span class="rounded-2xl bg-white px-3 py-1.5 shadow-md">
            <img src="{{ asset('images/logo.png') }}" alt="eLearn" class="h-10 w-auto">
        </span>
    @else
        <img src="{{ asset('images/logo.png') }}" alt="eLearn" class="h-14 w-auto dark:hidden">
        <span class="hidden dark:inline-flex items-center gap-2">
            <img src="{{ asset('images/logo-icon.png') }}" alt="" class="h-11 w-auto">
            <span class="text-2xl leading-none font-bold tracking-tight text-slate-800"><span class="text-emerald-500">e</span>Learn</span>
        </span>
    @endif
</span>
