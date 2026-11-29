<x-app-layout>
    <x-slot name="title">{{ __('My Certificates') }}</x-slot>
    <x-slot name="header">
        <h2>{{ __('My Certificates') }}</h2>
        <p class="text-sm text-slate-500 mt-0.5">{{ __('Certificates you have earned and courses you are working toward.') }}</p>
    </x-slot>

    <div class="px-4 sm:px-6 lg:px-8 pb-10 pt-2 space-y-6">

        <!-- ស្ថិតិ -->
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl ring-1 ring-slate-200 p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('Earned') }}</p>
                <p class="mt-1 text-3xl font-extrabold text-slate-900">{{ $certificates->count() }}</p>
            </div>
            <div class="bg-white rounded-2xl ring-1 ring-slate-200 p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('In progress') }}</p>
                <p class="mt-1 text-3xl font-extrabold text-slate-900">{{ $inProgress->count() }}</p>
            </div>
            <a href="{{ route('certificate.verify') }}" class="col-span-2 sm:col-span-1 bg-indigo-600 hover:bg-indigo-700 transition rounded-2xl p-5 text-white flex items-center justify-between gap-3">
                <span>
                    <span class="block font-bold">{{ __('Verify Certificate') }}</span>
                    <span class="block text-xs text-indigo-100 mt-0.5">{{ __('Check any certificate ID') }}</span>
                </span>
                <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>

        <!-- វិញ្ញាបនបត្រដែលទទួលបាន -->
        <section class="bg-white rounded-3xl ring-1 ring-slate-200 p-5 sm:p-7">
            <h3 class="text-lg font-bold text-slate-900">{{ __('Earned certificates') }}</h3>

            <div class="mt-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                @forelse($certificates as $cert)
                    @continue(! $cert->course)
                    <article x-data="{ copied: false }" class="relative overflow-hidden rounded-2xl ring-1 ring-slate-200 p-5 flex flex-col">
                        <div class="absolute -right-8 -top-8 w-28 h-28 rounded-full bg-indigo-50"></div>
                        <div class="relative flex items-start gap-3">
                            <span class="w-11 h-11 rounded-xl bg-indigo-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
                            </span>
                            <div class="min-w-0">
                                @if($cert->course->category)
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">{{ $cert->course->category->name }}</p>
                                @endif
                                <h4 class="font-bold text-slate-900 leading-snug line-clamp-2">{{ $cert->course->title }}</h4>
                                <p class="text-xs text-slate-500 mt-0.5">{{ __('Instructor') }}: {{ $cert->course->teacher->name ?? '—' }}</p>
                            </div>
                        </div>

                        <dl class="relative mt-4 grid grid-cols-2 gap-3 text-sm">
                            <div>
                                <dt class="text-xs text-slate-400">{{ __('Issued') }}</dt>
                                <dd class="font-semibold text-slate-700">{{ $cert->issued_at?->format('d M Y') }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-400">{{ __('Certificate ID') }}</dt>
                                <dd class="flex items-center gap-1.5">
                                    <code class="font-mono text-xs font-semibold text-slate-700">{{ $cert->code }}</code>
                                    <button type="button" title="{{ __('Copy') }}"
                                            @click="navigator.clipboard.writeText('{{ $cert->code }}'); copied = true; setTimeout(() => copied = false, 1500)"
                                            class="p-1 rounded-md text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                                        <svg x-show="!copied" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                        <svg x-show="copied" x-cloak class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    </button>
                                </dd>
                            </div>
                        </dl>

                        <div class="relative mt-5 pt-4 border-t border-slate-100 flex gap-2">
                            <a href="{{ route('student.certificate.download', $cert->course->slug) }}"
                               class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                {{ __('Download PDF') }}
                            </a>
                            <a href="{{ route('certificate.verify', ['code' => $cert->code]) }}"
                               class="inline-flex items-center justify-center px-3 py-2 rounded-xl ring-1 ring-slate-200 text-slate-700 hover:bg-slate-50 text-sm font-semibold transition">
                                {{ __('Verify') }}
                            </a>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full py-12 text-center">
                        <svg class="w-12 h-12 mx-auto text-slate-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        <p class="mt-3 font-semibold text-slate-700">{{ __('No certificates yet') }}</p>
                        <p class="text-sm text-slate-500">{{ __('Complete all lessons and pass the final quiz to earn your first certificate.') }}</p>
                    </div>
                @endforelse
            </div>
        </section>

        <!-- វគ្គដែលកំពុងរៀនឆ្ពោះទៅវិញ្ញាបនបត្រ -->
        @if($inProgress->isNotEmpty())
            <section class="bg-white rounded-3xl ring-1 ring-slate-200 p-5 sm:p-7">
                <h3 class="text-lg font-bold text-slate-900">{{ __('Working toward') }}</h3>
                <ul class="mt-4 divide-y divide-slate-100">
                    @foreach($inProgress as $course)
                        <li class="py-4 flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-6">
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold text-slate-900 truncate">{{ $course->title }}</p>
                                <div class="mt-2 flex items-center gap-3">
                                    <div class="h-2 flex-1 rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full rounded-full bg-indigo-600" style="width: {{ $course->progress }}%"></div>
                                    </div>
                                    <span class="text-xs font-bold text-slate-600 w-10 text-right">{{ $course->progress }}%</span>
                                </div>
                                <p class="mt-1.5 text-xs text-slate-500">
                                    @if($course->progress < 100)
                                        {{ __('Finish all lessons') }}@if($course->needs_quiz) · {{ __('then pass the final quiz') }}@endif
                                    @elseif($course->needs_quiz)
                                        {{ __('Lessons complete — pass the final quiz to unlock your certificate') }}
                                    @endif
                                </p>
                            </div>
                            <a href="{{ $course->progress >= 100 && $course->needs_quiz ? route('student.quiz.show', $course->slug) : route('student.learn', $course->slug) }}"
                               class="shrink-0 inline-flex items-center justify-center px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm transition">
                                {{ $course->progress >= 100 && $course->needs_quiz ? __('Take Quiz') : __('Continue') }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-app-layout>
