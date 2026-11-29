{{-- រូប Thumbnail វគ្គ (16:9) — បើគ្មានរូប បង្ហាញផ្ទៃ Pastel ស្រាល + icon ពណ៌តាម category
     (Option A៖ កុំប្រើពណ៌ឆ្អែតលើផ្ទៃធំ ទុកពណ៌ឱ្យ icon លេចធ្លោ) --}}
@props(['course', 'iconSize' => 'w-14 h-14'])

@php
    // [ផ្ទៃ pastel, ពណ៌ icon, រង្វង់តុបតែង, path icon]
    $styles = [
        'web-development'    => ['from-indigo-50 to-indigo-100 dark:from-indigo-500/10 dark:to-indigo-500/5', 'text-indigo-600 dark:text-indigo-300', 'bg-indigo-200/50', 'M8 9l-3 3 3 3m8-6l3 3-3 3m-5 4l2-14'],
        'mobile-development' => ['from-sky-50 to-sky-100 dark:from-sky-500/10 dark:to-sky-500/5',             'text-sky-600 dark:text-sky-300',       'bg-sky-200/50',    'M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z'],
        'network-security'   => ['from-emerald-50 to-emerald-100 dark:from-emerald-500/10 dark:to-emerald-500/5', 'text-emerald-600 dark:text-emerald-300', 'bg-emerald-200/50', 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z'],
        'database-design'    => ['from-amber-50 to-amber-100 dark:from-amber-500/10 dark:to-amber-500/5',     'text-amber-600 dark:text-amber-300',   'bg-amber-200/50',  'M4 7c0-1.657 3.582-3 8-3s8 1.343 8 3-3.582 3-8 3-8-1.343-8-3zm0 0v10c0 1.657 3.582 3 8 3s8-1.343 8-3V7M4 12c0 1.657 3.582 3 8 3s8-1.343 8-3'],
        'cloud-devops'       => ['from-blue-50 to-blue-100 dark:from-blue-500/10 dark:to-blue-500/5',         'text-blue-600 dark:text-blue-300',     'bg-blue-200/50',   'M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z'],
    ];
    [$bg, $tone, $blob, $icon] = $styles[$course->category->slug ?? ''] ?? ['from-slate-50 to-slate-100 dark:from-slate-500/10 dark:to-slate-500/5', 'text-slate-500 dark:text-slate-300', 'bg-slate-200/60', 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'];
@endphp

<div {{ $attributes->merge(['class' => 'aspect-video relative overflow-hidden']) }}>
    @if($course->thumbnail)
        <img src="{{ asset('storage/' . $course->thumbnail) }}" alt="{{ $course->title }}" loading="lazy"
             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
    @else
        <div class="w-full h-full bg-gradient-to-br {{ $bg }} relative flex items-center justify-center group-hover:scale-105 transition-transform duration-300">
            <div class="absolute -right-8 -bottom-8 w-36 h-36 rounded-full {{ $blob }} dark:opacity-20"></div>
            <div class="absolute -left-6 -top-6 w-20 h-20 rounded-full {{ $blob }} opacity-60 dark:opacity-10"></div>
            <svg class="relative {{ $iconSize }} {{ $tone }}" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
        </div>
    @endif
    {{ $slot }}
</div>
