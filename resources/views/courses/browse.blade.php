<x-app-layout>
    <x-slot name="title">{{ __('Browse Courses') }}</x-slot>
    <x-slot name="header">
        <h2>{{ __('Browse Courses') }}</h2>
        <p id="catalog-count" data-ajax-sync class="text-sm text-slate-500 mt-0.5">
            @if(request('search'))
                {{ __('Results for ":term"', ['term' => request('search')]) }} — {{ $courses->total() }} {{ __('courses') }}
            @else
                {{ $courses->total() }} {{ __('courses available') }}
            @endif
        </p>
    </x-slot>

    @php
        $pill = 'px-4 py-2 rounded-full text-sm font-medium whitespace-nowrap transition';
        $pillOn = 'bg-indigo-600 text-white';
        $pillOff = 'bg-slate-100 text-slate-600 hover:bg-slate-200';
    @endphp

    <div class="px-4 sm:px-6 lg:px-8 pb-10 pt-2">
        <section id="course-catalog" data-ajax-region class="bg-white rounded-3xl ring-1 ring-slate-200 p-5 sm:p-7 transition-opacity">

            <!-- ស្វែងរក + ច្រោះ -->
            <div class="flex flex-col-reverse xl:flex-row xl:items-start justify-between gap-4">
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('courses.index', array_filter(['search' => request('search')])) }}"
                       class="{{ $pill }} {{ ! request('category') ? $pillOn : $pillOff }}">{{ __('All courses') }}</a>
                    @foreach($categories as $category)
                        <a href="{{ route('courses.index', array_filter(['category' => $category->id, 'search' => request('search')])) }}"
                           class="{{ $pill }} {{ request('category') == $category->id ? $pillOn : $pillOff }}">{{ $category->name }}</a>
                    @endforeach
                </div>

                <form action="{{ route('courses.index') }}" method="GET" class="relative xl:w-72 shrink-0">
                    @if(request('category'))
                        <input type="hidden" name="category" value="{{ request('category') }}">
                    @endif
                    <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="{{ __('Search courses by title...') }}"
                           class="w-full pl-10 rounded-full border-transparent bg-slate-100 text-sm focus:bg-white focus:border-indigo-500 focus:ring-indigo-500">
                </form>
            </div>

            <!-- កាតវគ្គ -->
            <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-5">
                @forelse($courses as $course)
                    <x-course-card :course="$course" :enrolled-ids="$enrolledIds" />
                @empty
                    <div class="col-span-full py-16 text-center">
                        <svg class="w-12 h-12 mx-auto text-slate-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
                        <p class="mt-3 font-semibold text-slate-700">{{ __('No courses found matching your criteria.') }}</p>
                        <a href="{{ route('courses.index') }}" class="mt-2 inline-block text-indigo-600 hover:underline text-sm font-semibold">{{ __('Clear Filters') }}</a>
                    </div>
                @endforelse
            </div>

            @if($courses->hasPages())
                <div class="mt-6">{{ $courses->links() }}</div>
            @endif
        </section>
    </div>
</x-app-layout>
