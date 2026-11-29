{{-- មាតិកាទំព័រព័ត៌មាន (Help / Privacy / Terms) — ប្រើរួមទាំងទម្រង់ Sidebar និងទម្រង់សាធារណៈ --}}
@foreach($sections as $section)
    <section id="{{ $section['id'] }}" class="bg-white rounded-2xl ring-1 ring-slate-200 p-6 scroll-mt-24">
        <h2 class="text-lg font-bold text-slate-900">{{ $section['title'] }}</h2>
        <ul class="mt-4 space-y-3">
            @foreach($section['items'] as $item)
                <li class="flex items-start gap-3 text-sm text-slate-600 leading-relaxed">
                    <span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-indigo-500 shrink-0"></span>
                    {{ $item }}
                </li>
            @endforeach
        </ul>
    </section>
@endforeach
