<x-app-layout>
    <x-slot name="title">{{ __('Create Course') }}</x-slot>
    <x-slot name="header">
        <a href="{{ route('teacher.courses.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">← {{ __('Teacher Studio') }}</a>
        <h2 class="mt-0.5">{{ __('Create Course') }}</h2>
    </x-slot>

    @php $field = 'mt-1.5 block w-full rounded-xl border-slate-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500'; @endphp

    <div class="py-8 max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- ជំហាន -->
        <ol class="flex items-center gap-3 text-xs font-semibold mb-6">
            <li class="flex items-center gap-2 text-indigo-600"><span class="w-6 h-6 rounded-full bg-indigo-600 text-white flex items-center justify-center">1</span>{{ __('Course details') }}</li>
            <li class="flex-1 h-px bg-slate-200"></li>
            <li class="flex items-center gap-2 text-slate-400"><span class="w-6 h-6 rounded-full ring-1 ring-slate-300 flex items-center justify-center">2</span>{{ __('Lessons') }}</li>
            <li class="flex-1 h-px bg-slate-200"></li>
            <li class="flex items-center gap-2 text-slate-400"><span class="w-6 h-6 rounded-full ring-1 ring-slate-300 flex items-center justify-center">3</span>{{ __('Quiz') }}</li>
        </ol>

        <form action="{{ route('teacher.courses.store') }}" method="POST" enctype="multipart/form-data" class="bg-white p-6 sm:p-8 rounded-2xl ring-1 ring-slate-200 space-y-5">
            @csrf
            <div>
                <x-input-label for="title" :value="__('Course Title')" />
                <input id="title" type="text" name="title" value="{{ old('title') }}" required placeholder="{{ __('e.g. Mastering MySQL for Beginners') }}" class="{{ $field }}">
                <x-input-error :messages="$errors->get('title')" class="mt-1.5" />
            </div>

            <div class="grid sm:grid-cols-2 gap-5">
                <div>
                    <x-input-label for="category_id" :value="__('Category')" />
                    <select id="category_id" name="category_id" required class="{{ $field }}">
                        <option value="">{{ __('Select category') }}</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('category_id')" class="mt-1.5" />
                </div>
                <div>
                    <x-input-label for="level" :value="__('Level')" />
                    <select id="level" name="level" class="{{ $field }}">
                        @foreach(\App\Models\Course::LEVELS as $level)
                            <option value="{{ $level }}" @selected(old('level', 'beginner') === $level)>{{ __(ucfirst($level)) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <x-input-label for="description" :value="__('Course Description')" />
                <textarea id="description" name="description" rows="4" class="{{ $field }}">{{ old('description') }}</textarea>
            </div>

            <div>
                <x-input-label for="outcomes" :value="__('What students will learn')" />
                <textarea id="outcomes" name="outcomes" rows="4" placeholder="{{ __('One point per line, e.g. Design a normalized database') }}" class="{{ $field }}">{{ old('outcomes') }}</textarea>
                <p class="mt-1 text-xs text-slate-500">{{ __('Shown as a checklist on the course page (up to 8 points).') }}</p>
            </div>

            <div>
                <x-input-label for="thumbnail" :value="__('Thumbnail Image')" />
                <input id="thumbnail" type="file" name="thumbnail" accept="image/*"
                       class="mt-1.5 block w-full text-sm text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                <p class="mt-1 text-xs text-slate-500">{{ __('JPG, PNG or WEBP, up to 2 MB. 16:9 looks best.') }}</p>
                <x-input-error :messages="$errors->get('thumbnail')" class="mt-1.5" />
            </div>

            <div class="flex justify-end gap-3 pt-5 border-t border-slate-100">
                <a href="{{ route('teacher.courses.index') }}" class="px-4 py-2.5 rounded-xl ring-1 ring-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50">{{ __('Cancel') }}</a>
                <x-primary-button>{{ __('Save & Add Lessons') }} →</x-primary-button>
            </div>
        </form>

        <p class="mt-4 text-center text-xs text-slate-500">{{ __('New courses start as a draft — only you can see them until an admin publishes.') }}</p>
    </div>
</x-app-layout>
