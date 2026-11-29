<x-app-layout>
    <x-slot name="title">{{ __('Curriculum Builder') }} — {{ $course->title }}</x-slot>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <a href="{{ route('teacher.courses.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">← {{ __('Teacher Studio') }}</a>
                <div class="flex items-center gap-2 mt-0.5">
                    <h2 class="truncate">{{ $course->title }}</h2>
                    @php
                        $statusBadge = [
                            'published' => ['bg-emerald-100 text-emerald-700', __('Published')],
                            'pending'   => ['bg-sky-100 text-sky-700', __('Pending review')],
                            'draft'     => ['bg-amber-100 text-amber-800', __('Draft')],
                        ][$course->status] ?? ['bg-amber-100 text-amber-800', __('Draft')];
                    @endphp
                    <span class="shrink-0 text-[11px] font-semibold px-2 py-0.5 rounded-full {{ $statusBadge[0] }}">{{ $statusBadge[1] }}</span>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('courses.show', $course->slug) }}" target="_blank" class="px-3.5 py-2 bg-white ring-1 ring-slate-300 hover:bg-slate-50 text-slate-700 text-sm font-semibold rounded-xl transition">{{ __('Course Page') }}</a>
                <a href="{{ route('student.learn', $course->slug) }}" target="_blank" class="px-3.5 py-2 bg-white ring-1 ring-slate-300 hover:bg-slate-50 text-slate-700 text-sm font-semibold rounded-xl transition">{{ __('Preview') }}</a>
                <a href="{{ route('teacher.courses.students', $course->id) }}" class="px-3.5 py-2 bg-white ring-1 ring-slate-300 hover:bg-slate-50 text-slate-700 text-sm font-semibold rounded-xl transition">👥 {{ __('Students') }}</a>
                <a href="{{ route('teacher.quiz.manage', $course->id) }}" class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">📝 {{ __('Final Quiz') }}</a>
            </div>
        </div>
    </x-slot>

    @php
        $typeBadges = [
            'video_link' => ['bg-indigo-50 text-indigo-700', __('Video')],
            'video_file' => ['bg-indigo-50 text-indigo-700', __('Video')],
            'pdf'        => ['bg-rose-50 text-rose-700', __('PDF')],
            'slide'      => ['bg-amber-50 text-amber-700', __('Slide')],
        ];
        $field = 'mt-1.5 block w-full rounded-xl border-slate-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500';
    @endphp

    <div class="py-8 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        @if($errors->any())
            <div class="p-4 rounded-xl bg-rose-50 ring-1 ring-rose-200 text-sm text-rose-700">
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <!-- ស្ថានភាពវគ្គ៖ ស្នើសុំពិនិត្យ / ឈប់ផ្សព្វផ្សាយ -->
        @php
            $statusInfo = [
                'draft'     => ['bg-amber-50 ring-amber-200 text-amber-900', __('This course is a draft. Only you can see it.'), __('When your lessons are ready, submit it for an admin to review and publish.')],
                'pending'   => ['bg-sky-50 ring-sky-200 text-sky-900', __('Waiting for admin review.'), __('You can keep editing while you wait.')],
                'published' => ['bg-emerald-50 ring-emerald-200 text-emerald-900', __('This course is live.'), __('Students can find and enroll in it.')],
            ][$course->status] ?? null;
        @endphp
        @if($statusInfo)
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-2xl ring-1 {{ $statusInfo[0] }}">
                <div>
                    <p class="text-sm font-bold">{{ $statusInfo[1] }}</p>
                    <p class="text-xs opacity-80">{{ $statusInfo[2] }}</p>
                </div>
                <div class="flex gap-2 shrink-0">
                    @if($course->status === 'draft')
                        <form action="{{ route('teacher.courses.submitReview', $course->id) }}" method="POST">
                            @csrf
                            <button class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-sm">{{ __('Submit for review') }}</button>
                        </form>
                    @else
                        <form action="{{ route('teacher.courses.unpublish', $course->id) }}" method="POST"
                              data-confirm="{{ $course->status === 'published' ? __('Unpublish this course? Students will no longer find it.') : __('Cancel the review request?') }}" data-confirm-tone="primary">
                            @csrf
                            <button class="px-4 py-2 bg-white ring-1 ring-slate-300 hover:bg-slate-50 text-slate-700 text-sm font-semibold rounded-xl">
                                {{ $course->status === 'published' ? __('Unpublish') : __('Cancel request') }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @endif

        <!-- ព័ត៌មានវគ្គ -->
        <section class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden" x-data="{ open: {{ $errors->hasAny(['title', 'category_id', 'thumbnail', 'description', 'outcomes', 'level']) ? 'true' : 'false' }} }">
            <button type="button" @click="open = !open" class="w-full flex items-center justify-between gap-4 p-5 text-left hover:bg-slate-50 transition">
                <span class="flex items-center gap-4 min-w-0">
                    <x-course-thumb :course="$course" icon-size="w-6 h-6" class="w-24 rounded-lg shrink-0" />
                    <span class="min-w-0">
                        <span class="block font-bold text-slate-900">{{ __('Course Details') }}</span>
                        <span class="block text-xs text-slate-500 truncate">{{ $course->category->name ?? __('General') }} • {{ __(ucfirst($course->level ?? 'beginner')) }}</span>
                    </span>
                </span>
                <span class="shrink-0 text-sm font-semibold text-indigo-600" x-text="open ? @js(__('Close')) : @js(__('Edit'))"></span>
            </button>

            <div x-show="open" x-cloak x-transition.opacity class="border-t border-slate-100 p-5 sm:p-6 space-y-6">
                <form action="{{ route('teacher.courses.update', $course->id) }}" method="POST" enctype="multipart/form-data" class="grid sm:grid-cols-2 gap-5">
                    @csrf
                    @method('PUT')
                    <div class="sm:col-span-2">
                        <x-input-label for="title" :value="__('Course Title')" />
                        <input id="title" type="text" name="title" value="{{ old('title', $course->title) }}" required class="{{ $field }}">
                    </div>
                    <div>
                        <x-input-label for="category_id" :value="__('Category')" />
                        <select id="category_id" name="category_id" required class="{{ $field }}">
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('category_id', $course->category_id) == $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="level" :value="__('Level')" />
                        <select id="level" name="level" class="{{ $field }}">
                            @foreach(\App\Models\Course::LEVELS as $level)
                                <option value="{{ $level }}" @selected(old('level', $course->level) === $level)>{{ __(ucfirst($level)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <x-input-label for="description" :value="__('Course Description')" />
                        <textarea id="description" name="description" rows="4" class="{{ $field }}">{{ old('description', $course->description) }}</textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <x-input-label for="outcomes" :value="__('What students will learn')" />
                        <textarea id="outcomes" name="outcomes" rows="4" placeholder="{{ __('One point per line, e.g. Design a normalized database') }}" class="{{ $field }}">{{ old('outcomes', implode("\n", $course->outcomes ?? [])) }}</textarea>
                        <p class="mt-1 text-xs text-slate-500">{{ __('Shown as a checklist on the course page (up to 8 points).') }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <x-input-label for="thumbnail" :value="__('Thumbnail Image')" />
                        <input id="thumbnail" type="file" name="thumbnail" accept="image/*"
                               class="mt-1.5 block w-full text-sm text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                        <p class="mt-1 text-xs text-slate-500">{{ __('JPG, PNG or WEBP, up to 2 MB. 16:9 looks best.') }}</p>
                    </div>
                    <div class="sm:col-span-2 flex justify-end">
                        <x-primary-button>{{ __('Save Changes') }}</x-primary-button>
                    </div>
                </form>

                <form action="{{ route('teacher.courses.destroy', $course->id) }}" method="POST"
                      class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-xl bg-rose-50 ring-1 ring-rose-200"
                      data-confirm="{{ __('Delete this course and all its lessons and files? This cannot be undone.') }}" data-confirm-ok="{{ __('Delete') }}">
                    @csrf
                    @method('DELETE')
                    <div>
                        <p class="text-sm font-semibold text-rose-800">{{ __('Delete Course') }}</p>
                        <p class="text-xs text-rose-700">{{ __('Deleting a course removes all its sections, lessons, files and enrollments.') }}</p>
                    </div>
                    <x-danger-button class="shrink-0">{{ __('Delete Course') }}</x-danger-button>
                </form>
            </div>
        </section>

        <!-- កម្មវិធីសិក្សា -->
        <div class="flex items-center justify-between pt-2">
            <h3 class="text-lg font-bold text-slate-900">{{ __('Curriculum') }}</h3>
            <span class="text-xs text-slate-500">
                {{ trans_choice(':count section|:count sections', $course->sections->count(), ['count' => $course->sections->count()]) }}
                • {{ trans_choice(':count lesson|:count lessons', $course->sections->sum(fn ($s) => $s->lessons->count()), ['count' => $course->sections->sum(fn ($s) => $s->lessons->count())]) }}
            </span>
        </div>

        <div class="space-y-4">
            @forelse($course->sections as $section)
                <section class="bg-white rounded-2xl ring-1 ring-slate-200 overflow-hidden" x-data="{ type: 'video_link', adding: {{ $section->lessons->isEmpty() ? 'true' : 'false' }}, renaming: false }">
                    <div class="px-5 py-3 bg-slate-50 border-b border-slate-200 flex justify-between items-center gap-3">
                        <span x-show="!renaming" class="flex items-center gap-2 font-bold text-slate-800 text-sm min-w-0">
                            <span class="w-7 h-7 rounded-lg bg-white ring-1 ring-slate-200 text-slate-500 text-xs flex items-center justify-center shrink-0">{{ $loop->iteration }}</span>
                            <span class="truncate">{{ $section->title }}</span>
                        </span>

                        <!-- កែចំណងជើងជំពូក -->
                        <form x-show="renaming" x-cloak action="{{ route('teacher.sections.update', $section->id) }}" method="POST" class="flex-1 flex gap-2">
                            @csrf @method('PUT')
                            <input type="text" name="title" value="{{ $section->title }}" required class="flex-1 rounded-lg border-slate-300 text-sm py-1.5 focus:border-indigo-500 focus:ring-indigo-500">
                            <button class="px-3 py-1.5 bg-indigo-600 text-white text-xs font-semibold rounded-lg">{{ __('Save') }}</button>
                            <button type="button" @click="renaming = false" class="px-3 py-1.5 text-xs font-semibold text-slate-600">{{ __('Cancel') }}</button>
                        </form>

                        <div x-show="!renaming" class="flex items-center gap-0.5 shrink-0">
                            <span class="hidden sm:inline text-xs text-slate-500 mr-2">{{ trans_choice(':count lesson|:count lessons', $section->lessons->count(), ['count' => $section->lessons->count()]) }}</span>
                            @include('teacher.courses.partials.move-buttons', ['route' => route('teacher.sections.move', $section->id), 'first' => $loop->first, 'last' => $loop->last])
                            <button type="button" @click="renaming = true" class="p-1.5 rounded-lg text-slate-400 hover:text-indigo-600 hover:bg-white" title="{{ __('Rename') }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </button>
                            <form action="{{ route('teacher.sections.destroy', $section->id) }}" method="POST" data-confirm="{{ __('Delete this section and all its lessons and files?') }}" data-confirm-ok="{{ __('Delete') }}">
                                @csrf @method('DELETE')
                                <button class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-white" title="{{ __('Delete') }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @foreach($section->lessons as $lesson)
                            @php [$badgeTone, $badgeLabel] = $typeBadges[$lesson->content_type] ?? $typeBadges['video_link']; @endphp
                            <div class="px-5 py-4 space-y-3" x-data="{ upload: false, editing: false, editType: '{{ $lesson->content_type }}' }">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <span class="text-[11px] font-semibold px-2 py-0.5 rounded-md shrink-0 {{ $badgeTone }}">{{ $badgeLabel }}</span>
                                        <span class="font-medium text-slate-800 text-sm truncate">{{ $lesson->title }}</span>
                                        @if($lesson->duration)
                                            <span class="hidden sm:inline text-xs text-slate-400 shrink-0">{{ max(1, (int) round($lesson->duration / 60)) }} {{ __('min') }}</span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-0.5 shrink-0">
                                        @include('teacher.courses.partials.move-buttons', ['route' => route('teacher.lessons.move', $lesson->id), 'first' => $loop->first, 'last' => $loop->last])
                                        <a href="{{ route('student.learn', ['course' => $course->slug, 'lesson' => $lesson->id]) }}" target="_blank" class="px-2 py-1.5 text-xs font-semibold text-slate-600 hover:text-indigo-600 rounded-lg hover:bg-slate-100">{{ __('View') }}</a>
                                        <button type="button" @click="editing = !editing; upload = false" class="px-2 py-1.5 text-xs font-semibold text-slate-600 hover:text-indigo-600 rounded-lg hover:bg-slate-100">{{ __('Edit') }}</button>
                                        {{-- Quiz មេរៀន៖ សិស្សត្រូវជាប់ ទើបទៅមេរៀនបន្ទាប់ --}}
                                        @php $lessonQuizCount = $lesson->quiz?->questions_count ?? 0; @endphp
                                        <a href="{{ route('teacher.lesson-quiz.manage', $lesson->id) }}"
                                           class="px-2 py-1.5 text-xs font-semibold rounded-lg {{ $lessonQuizCount ? 'text-indigo-700 bg-indigo-50 hover:bg-indigo-100' : 'text-slate-600 hover:text-indigo-600 hover:bg-slate-100' }}"
                                           title="{{ __('Lesson quiz — students must pass it to continue') }}">
                                            📝<span class="hidden sm:inline"> {{ __('Quiz') }}</span>@if($lessonQuizCount) <span class="font-bold">({{ $lessonQuizCount }})</span>@endif
                                        </a>
                                        <button type="button" @click="upload = !upload; editing = false" class="px-2 py-1.5 text-xs font-semibold text-slate-600 hover:text-indigo-600 rounded-lg hover:bg-slate-100">📎<span class="hidden sm:inline"> {{ __('Add file') }}</span></button>
                                        <form action="{{ route('teacher.lessons.destroy', $lesson->id) }}" method="POST" data-confirm="{{ __('Delete this lesson and its files?') }}" data-confirm-ok="{{ __('Delete') }}">
                                            @csrf @method('DELETE')
                                            <button class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50" title="{{ __('Delete') }}">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                <!-- កែមេរៀន -->
                                <form x-show="editing" x-cloak x-transition.opacity action="{{ route('teacher.lessons.update', $lesson->id) }}" method="POST" enctype="multipart/form-data"
                                      class="sm:ml-14 grid grid-cols-1 md:grid-cols-12 gap-3 items-end p-4 rounded-xl bg-slate-50 ring-1 ring-slate-200">
                                    @csrf @method('PUT')
                                    <div class="md:col-span-5">
                                        <x-input-label :value="__('Lesson Title')" class="text-xs" />
                                        <input type="text" name="title" value="{{ $lesson->title }}" required class="{{ $field }}">
                                    </div>
                                    <div class="md:col-span-4">
                                        <x-input-label :value="__('Content Type')" class="text-xs" />
                                        <select name="content_type" x-model="editType" class="{{ $field }}">
                                            <option value="video_link">{{ __('YouTube / Video URL') }}</option>
                                            <option value="video_file">{{ __('Upload Video File') }}</option>
                                            <option value="pdf">{{ __('Upload PDF Document') }}</option>
                                            <option value="slide">{{ __('Upload Presentation Slide') }}</option>
                                        </select>
                                    </div>
                                    <div class="md:col-span-3">
                                        <x-input-label :value="__('Duration (min)')" class="text-xs" />
                                        <input type="number" name="duration_minutes" min="0" value="{{ $lesson->duration ? (int) round($lesson->duration / 60) : '' }}" class="{{ $field }}">
                                    </div>
                                    <div class="md:col-span-9" x-show="editType === 'video_link'">
                                        <x-input-label :value="__('Video URL')" class="text-xs" />
                                        <input type="url" name="video_link" value="{{ $lesson->content_type === 'video_link' ? $lesson->content_url : '' }}" class="{{ $field }}">
                                    </div>
                                    <div class="md:col-span-9" x-show="editType !== 'video_link'" x-cloak>
                                        <x-input-label :value="__('Replace file (optional)')" class="text-xs" />
                                        <input type="file" name="file_upload" class="mt-1.5 block w-full text-xs text-slate-500 file:mr-2 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-white file:text-slate-700">
                                    </div>
                                    <div class="md:col-span-3 flex gap-2">
                                        <button class="flex-1 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm rounded-xl">{{ __('Save') }}</button>
                                        <button type="button" @click="editing = false" class="px-3 py-2.5 text-sm font-semibold text-slate-600">{{ __('Cancel') }}</button>
                                    </div>
                                </form>

                                @if($lesson->attachments->isNotEmpty())
                                    <div class="sm:pl-14 space-y-1.5">
                                        @foreach($lesson->attachments as $att)
                                            <div class="flex items-center justify-between gap-3 text-xs bg-slate-50 ring-1 ring-slate-200 px-3 py-2 rounded-lg">
                                                <span class="truncate text-slate-600">📎 {{ $att->name }} <span class="text-slate-400">({{ $att->formatted_size }})</span></span>
                                                <form action="{{ route('lessons.attachments.destroy', $att->id) }}" method="POST" data-confirm="{{ __('Are you sure you want to delete this file?') }}" data-confirm-ok="{{ __('Delete') }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-rose-600 hover:text-rose-700 font-semibold">{{ __('Delete') }}</button>
                                                </form>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                <form x-show="upload" x-cloak x-transition.opacity action="{{ route('lessons.attachments.store', $lesson->id) }}" method="POST" enctype="multipart/form-data"
                                      class="sm:ml-14 flex flex-col sm:flex-row sm:items-center gap-2 p-3 rounded-xl bg-indigo-50/50 ring-1 ring-indigo-100">
                                    @csrf
                                    <input type="file" name="attachment" required
                                           class="flex-1 text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-white file:text-slate-700 hover:file:bg-slate-100">
                                    <button type="submit" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg">{{ __('Upload') }}</button>
                                    <span class="text-[11px] text-slate-500">PDF, Office, ZIP, TXT, {{ __('images') }} • ≤ 20 MB</span>
                                </form>
                            </div>
                        @endforeach
                    </div>

                    <!-- បន្ថែមមេរៀន -->
                    <div class="border-t border-dashed border-slate-200">
                        <button type="button" x-show="!adding" @click="adding = true" class="w-full px-5 py-3 text-sm font-semibold text-indigo-600 hover:bg-indigo-50/50 text-left transition">+ {{ __('Add Lesson') }}</button>
                        <form x-show="adding" x-cloak action="{{ route('teacher.lessons.store', $section->id) }}" method="POST" enctype="multipart/form-data" class="p-5 grid grid-cols-1 md:grid-cols-12 gap-3 items-end bg-slate-50/50">
                            @csrf
                            <div class="md:col-span-3">
                                <x-input-label :value="__('Lesson Title')" class="text-xs" />
                                <input type="text" name="title" required class="{{ $field }}">
                            </div>
                            <div class="md:col-span-1">
                                <x-input-label :value="__('Min')" class="text-xs" />
                                <input type="number" name="duration_minutes" min="0" placeholder="10" class="{{ $field }}">
                            </div>
                            <div class="md:col-span-3">
                                <x-input-label :value="__('Content Type')" class="text-xs" />
                                <select name="content_type" x-model="type" class="{{ $field }}">
                                    <option value="video_link">{{ __('YouTube / Video URL') }}</option>
                                    <option value="video_file">{{ __('Upload Video File') }}</option>
                                    <option value="pdf">{{ __('Upload PDF Document') }}</option>
                                    <option value="slide">{{ __('Upload Presentation Slide') }}</option>
                                </select>
                            </div>
                            <div class="md:col-span-3" x-show="type === 'video_link'">
                                <x-input-label :value="__('Video URL')" class="text-xs" />
                                <input type="url" name="video_link" placeholder="https://youtube.com/..." class="{{ $field }}">
                            </div>
                            <div class="md:col-span-3" x-show="type !== 'video_link'" x-cloak>
                                <x-input-label :value="__('Upload File')" class="text-xs" />
                                <input type="file" name="file_upload" class="mt-1.5 block w-full text-xs text-slate-500 file:mr-2 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-white file:text-slate-700">
                            </div>
                            <div class="md:col-span-2">
                                <button type="submit" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm rounded-xl shadow-sm">{{ __('Add') }}</button>
                            </div>
                        </form>
                    </div>
                </section>
            @empty
                <div class="text-center py-10 bg-white rounded-2xl ring-1 ring-dashed ring-slate-300">
                    <p class="font-semibold text-slate-700">{{ __('No sections added yet.') }}</p>
                    <p class="text-sm text-slate-500 mt-1">{{ __('Start by adding your first section (chapter) below.') }}</p>
                </div>
            @endforelse

            <!-- បន្ថែមជំពូក -->
            <form action="{{ route('teacher.sections.store', $course->id) }}" method="POST" class="flex flex-col sm:flex-row gap-3 p-4 bg-white rounded-2xl ring-1 ring-slate-200">
                @csrf
                <input type="text" name="title" placeholder="{{ __('New section title, e.g. Chapter 1: Course Overview') }}" required
                       class="flex-1 rounded-xl border-slate-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500">
                <button type="submit" class="px-5 py-2.5 bg-slate-900 hover:bg-black text-white rounded-xl text-sm font-semibold">+ {{ __('Add Section') }}</button>
            </form>
        </div>
    </div>
</x-app-layout>
