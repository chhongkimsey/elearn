<x-app-layout>
    <x-slot name="title">{{ __('Categories') }}</x-slot>
    <x-slot name="header">
        <a href="{{ route('admin.dashboard') }}" class="text-xs font-semibold text-indigo-600 hover:underline">← {{ __('Admin Dashboard') }}</a>
        <h2 class="mt-0.5">{{ __('Categories') }}</h2>
    </x-slot>

    <div class="py-8 max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">
        @if($errors->any())
            <div class="p-4 rounded-xl bg-rose-50 ring-1 ring-rose-200 text-sm text-rose-700">
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <!-- បន្ថែម Category -->
        <form action="{{ route('admin.categories.store') }}" method="POST" class="flex flex-col sm:flex-row gap-3 p-4 bg-white rounded-2xl ring-1 ring-slate-200">
            @csrf
            <input type="text" name="name" required maxlength="100" placeholder="{{ __('New category name, e.g. Graphic Design') }}"
                   class="flex-1 rounded-xl border-slate-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500">
            <x-primary-button>+ {{ __('Add Category') }}</x-primary-button>
        </form>

        <div class="bg-white rounded-2xl ring-1 ring-slate-200 divide-y divide-slate-100 overflow-hidden">
            @forelse($categories as $category)
                <div class="px-5 py-3.5 flex items-center justify-between gap-3" x-data="{ editing: false }">
                    <div x-show="!editing" class="min-w-0">
                        <p class="font-semibold text-slate-900 truncate">{{ $category->name }}</p>
                        <p class="text-xs text-slate-500">{{ trans_choice(':count course|:count courses', $category->courses_count, ['count' => $category->courses_count]) }} • /{{ $category->slug }}</p>
                    </div>
                    <form x-show="editing" x-cloak action="{{ route('admin.categories.update', $category) }}" method="POST" class="flex-1 flex gap-2">
                        @csrf @method('PUT')
                        <input type="text" name="name" value="{{ $category->name }}" required maxlength="100" class="flex-1 rounded-lg border-slate-300 text-sm py-1.5 focus:border-indigo-500 focus:ring-indigo-500">
                        <button class="px-3 py-1.5 bg-indigo-600 text-white text-xs font-semibold rounded-lg">{{ __('Save') }}</button>
                        <button type="button" @click="editing = false" class="px-3 py-1.5 text-xs font-semibold text-slate-600">{{ __('Cancel') }}</button>
                    </form>
                    <div x-show="!editing" class="flex items-center gap-1 shrink-0">
                        <a href="{{ route('home', ['category' => $category->id]) }}#courses" target="_blank" class="px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:text-indigo-600 rounded-lg hover:bg-slate-100">{{ __('View') }}</a>
                        <button type="button" @click="editing = true" class="px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:text-indigo-600 rounded-lg hover:bg-slate-100">{{ __('Rename') }}</button>
                        <form action="{{ route('admin.categories.destroy', $category) }}" method="POST"
                              data-confirm="{{ __('Delete this category? Its courses will become uncategorized.') }}" data-confirm-ok="{{ __('Delete') }}">
                            @csrf @method('DELETE')
                            <button class="px-2.5 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50 rounded-lg">{{ __('Delete') }}</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="px-5 py-10 text-center text-sm text-slate-400">{{ __('No categories yet.') }}</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
