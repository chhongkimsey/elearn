<x-app-layout>
    <x-slot name="title">{{ __('Settings') }}</x-slot>

    @php
        $gb = fn ($b) => $b >= 1073741824 ? number_format($b / 1073741824, 2) . ' GB' : number_format($b / 1048576, 1) . ' MB';
        $storagePct = $storageQuota > 0 ? min(100, (int) round($storageUsed / $storageQuota * 100)) : 0;

        // tab ដែលត្រូវបើក៖ ?tab=… ឬ tab ដែលមានកំហុស / ទើបរក្សាទុក
        $openTab = request('tab');
        if ($errors->updatePassword->isNotEmpty() || $errors->userDeletion->isNotEmpty() || session('status') === 'password-updated') {
            $openTab = 'security';
        } elseif ($errors->hasAny(['name', 'email', 'phone', 'photo'])) {
            $openTab = 'profile';
        }
        $tabs = [
            'profile'       => ['M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z', __('Profile')],
            'security'      => ['M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z', __('Security')],
            'appearance'    => ['M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01', __('Appearance')],
            'notifications' => ['M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9', __('Notifications')],
            'system'        => ['M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z', __('System')],
        ];
        $openTab = array_key_exists($openTab, $tabs) ? $openTab : 'profile';
        $field = 'mt-1.5 block w-full rounded-xl border-slate-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500';
        $card = 'bg-white rounded-2xl ring-1 ring-slate-200 p-6';
    @endphp

    <div class="pb-10 pt-2 px-4 sm:px-6 lg:px-8"
         x-data="{
            tab: '{{ $openTab }}',
            theme: (() => { try { return localStorage.getItem('theme') || 'light' } catch (e) { return 'light' } })(),
            fontSize: (() => { try { return localStorage.getItem('fontSize') || 'base' } catch (e) { return 'base' } })(),
            setTheme(t) { this.theme = t; window.applyTheme(t); },
            setFont(s) { this.fontSize = s; window.applyFontSize(s); },
         }">

        <div class="flex flex-col md:flex-row gap-6 items-start">
            <!-- Tabs -->
            <nav class="w-full md:w-60 shrink-0 bg-white rounded-2xl ring-1 ring-slate-200 p-2 flex md:flex-col gap-1 overflow-x-auto scrollbar-none md:sticky md:top-24">
                @foreach($tabs as $key => [$icon, $label])
                    <button type="button" @click="tab = '{{ $key }}'; history.replaceState(null, '', '?tab={{ $key }}')"
                            :class="tab === '{{ $key }}' ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50'"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm text-left whitespace-nowrap transition">
                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                        {{ $label }}
                    </button>
                @endforeach
            </nav>

            <div class="flex-1 min-w-0 space-y-6 w-full">

                {{-- ===== Profile ===== --}}
                <section x-show="tab === 'profile'" class="{{ $card }}">
                    <h2 class="text-lg font-bold text-slate-900">{{ __('My Profile') }}</h2>
                    <p class="text-sm text-slate-500 mb-6">{{ __('Update your personal information.') }}</p>

                    <form method="POST" action="{{ route('settings.profile') }}" enctype="multipart/form-data" class="space-y-5 max-w-xl"
                          x-data="{ preview: null, remove: false }">
                        @csrf @method('PATCH')

                        <div class="flex items-center gap-5">
                            <!-- ចុចលើរូប ដើម្បីជ្រើសរូបថ្មី -->
                            <label class="relative shrink-0 cursor-pointer group" title="{{ __('Change photo') }}">
                                <template x-if="preview">
                                    <img :src="preview" alt="" class="w-20 h-20 rounded-full object-cover ring-2 ring-indigo-400">
                                </template>
                                <template x-if="!preview">
                                    <span x-show="!remove">
                                        <x-avatar :user="$user" size="w-20 h-20 text-2xl" class="ring-2 ring-slate-200 group-hover:ring-indigo-400 transition" />
                                    </span>
                                </template>
                                <span x-show="remove && !preview" x-cloak class="w-20 h-20 rounded-full bg-slate-100 text-slate-400 text-2xl font-bold flex items-center justify-center">?</span>
                                <span class="absolute -bottom-0.5 -right-0.5 w-7 h-7 rounded-full bg-indigo-600 group-hover:bg-indigo-700 text-white flex items-center justify-center ring-2 ring-white">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                </span>
                                <input type="file" name="photo" accept="image/*" class="hidden"
                                       @change="const f = $event.target.files[0]; if (f) { preview = URL.createObjectURL(f); remove = false }">
                            </label>
                            <div>
                                <p class="font-bold text-lg text-slate-900">{{ $user->name }}</p>
                                <span class="inline-block mt-1 text-xs font-semibold px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700">{{ __(ucfirst($user->role)) }}</span>
                                <div class="mt-2 flex gap-3 text-xs">
                                    <span x-show="preview" x-cloak class="text-emerald-600 font-semibold">✓ {{ __('Photo selected — click Save') }}</span>
                                    @if($user->avatar)
                                        <label x-show="!preview" class="inline-flex items-center gap-1.5 text-rose-600 cursor-pointer">
                                            <input type="checkbox" name="remove_photo" value="1" x-model="remove" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500 w-3.5 h-3.5">
                                            {{ __('Remove photo') }}
                                        </label>
                                    @endif
                                </div>
                                <x-input-error :messages="$errors->get('photo')" class="mt-1" />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="name" :value="__('Name')" />
                            <input id="name" name="name" value="{{ old('name', $user->name) }}" required class="{{ $field }}">
                            <x-input-error :messages="$errors->get('name')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="email" :value="__('Email')" />
                            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="{{ $field }}">
                            <x-input-error :messages="$errors->get('email')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="phone" :value="__('Phone')" />
                            <input id="phone" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="{{ __('Optional') }}" class="{{ $field }}">
                            <x-input-error :messages="$errors->get('phone')" class="mt-1" />
                        </div>
                        <div class="flex justify-end pt-2">
                            <x-primary-button>✓ {{ __('Save') }}</x-primary-button>
                        </div>
                    </form>
                </section>

                {{-- ===== Security ===== --}}
                <div x-show="tab === 'security'" x-cloak class="space-y-6">
                    <section class="{{ $card }}">
                        <h2 class="text-lg font-bold text-slate-900">{{ __('Change Password') }}</h2>
                        <p class="text-sm text-slate-500 mb-6">{{ __('Use a long, random password to stay secure.') }}</p>
                        @if(session('status') === 'password-updated')
                            <p class="mb-4 p-3 rounded-xl bg-emerald-50 text-emerald-700 text-sm font-medium">✓ {{ __('Password updated.') }}</p>
                        @endif
                        <form method="POST" action="{{ route('password.update') }}" class="space-y-5 max-w-xl">
                            @csrf @method('PUT')
                            <div>
                                <x-input-label for="current_password" :value="__('Current Password')" />
                                <input id="current_password" name="current_password" type="password" autocomplete="current-password" class="{{ $field }}">
                                <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-1" />
                            </div>
                            <div>
                                <x-input-label for="password" :value="__('New Password')" />
                                <input id="password" name="password" type="password" autocomplete="new-password" class="{{ $field }}">
                                <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-1" />
                            </div>
                            <div>
                                <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
                                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="{{ $field }}">
                            </div>
                            <div class="flex justify-end pt-2">
                                <x-primary-button>{{ __('Update password') }}</x-primary-button>
                            </div>
                        </form>
                    </section>

                    <section class="bg-white rounded-2xl ring-1 ring-rose-200 p-6">
                        <h2 class="text-lg font-bold text-rose-600">{{ __('Delete Account') }}</h2>
                        <p class="text-sm text-slate-500 mb-4">{{ __('This permanently deletes your account and all its data.') }}</p>
                        <form method="POST" action="{{ route('profile.destroy') }}" class="flex flex-col sm:flex-row gap-2 max-w-xl"
                              data-confirm="{{ __('Delete your account permanently? This cannot be undone.') }}" data-confirm-ok="{{ __('Delete') }}">
                            @csrf @method('DELETE')
                            <input name="password" type="password" placeholder="{{ __('Confirm with your password') }}" required
                                   class="flex-1 rounded-xl border-slate-300 shadow-sm text-sm focus:border-rose-500 focus:ring-rose-500">
                            <x-danger-button>{{ __('Delete') }}</x-danger-button>
                        </form>
                        <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
                    </section>
                </div>

                {{-- ===== Appearance ===== --}}
                <section x-show="tab === 'appearance'" x-cloak class="{{ $card }}">
                    <h2 class="text-lg font-bold text-slate-900">{{ __('Appearance') }}</h2>
                    <p class="text-sm text-slate-500 mb-6">{{ __('Choose how eLearn looks on this device (saved in your browser).') }}</p>

                    <p class="text-sm font-semibold text-slate-700 mb-3">{{ __('Theme') }}</p>
                    <div class="grid grid-cols-3 gap-3 max-w-xl mb-8">
                        @foreach(['light' => ['☀️', __('Light')], 'dark' => ['🌙', __('Dark')], 'system' => ['💻', __('System')]] as $val => [$emoji, $lbl])
                            <button type="button" @click="setTheme('{{ $val }}')"
                                    :class="theme === '{{ $val }}' ? 'ring-2 ring-indigo-600 bg-indigo-50' : 'ring-1 ring-slate-200 hover:ring-slate-300'"
                                    class="flex flex-col items-center gap-2 py-4 rounded-xl text-sm font-medium text-slate-700 transition">
                                <span class="text-2xl">{{ $emoji }}</span>{{ $lbl }}
                            </button>
                        @endforeach
                    </div>

                    <p class="text-sm font-semibold text-slate-700 mb-3">{{ __('Font size') }}</p>
                    <div class="grid grid-cols-3 gap-3 max-w-xl">
                        @foreach(['sm' => ['text-sm', __('Small')], 'base' => ['text-base', __('Default')], 'lg' => ['text-lg', __('Large')]] as $val => [$size, $lbl])
                            <button type="button" @click="setFont('{{ $val }}')"
                                    :class="fontSize === '{{ $val }}' ? 'ring-2 ring-indigo-600 bg-indigo-50' : 'ring-1 ring-slate-200 hover:ring-slate-300'"
                                    class="py-3 rounded-xl font-medium text-slate-700 transition">
                                <span class="{{ $size }}">Aa</span>
                                <span class="block text-xs text-slate-500 mt-1">{{ $lbl }}</span>
                            </button>
                        @endforeach
                    </div>
                </section>

                {{-- ===== Notifications ===== --}}
                <section x-show="tab === 'notifications'" x-cloak class="{{ $card }}">
                    <h2 class="text-lg font-bold text-slate-900">{{ __('Notifications') }}</h2>
                    <p class="text-sm text-slate-500 mb-6">{{ __('Choose what you get notified about.') }}</p>
                    <form method="POST" action="{{ route('settings.preferences') }}" class="max-w-xl">
                        @csrf @method('PATCH')
                        @php
                            $toggles = [
                                'notify_comments'       => [__('Lesson discussions'), __('New comments in lessons you take part in.')],
                                'notify_course_updates' => [__('Course updates'), __('New lessons, new quizzes, and when your course is published.')],
                            ];
                            if (in_array($user->role, ['teacher', 'admin'], true)) {
                                $toggles['notify_teaching'] = [__('Teaching activity'), __('New enrollments, quiz results and review requests.')];
                            }
                        @endphp
                        <div class="divide-y divide-slate-100">
                            @foreach($toggles as $key => [$label, $hint])
                                <label class="flex items-center justify-between gap-4 py-4 cursor-pointer">
                                    <span>
                                        <span class="block text-sm font-semibold text-slate-800">{{ $label }}</span>
                                        <span class="block text-xs text-slate-500">{{ $hint }}</span>
                                    </span>
                                    <!-- ប៊ូតុងបិទ/បើក -->
                                    <span class="relative shrink-0">
                                        <input type="checkbox" name="prefs[{{ $key }}]" value="1" @checked($user->preference($key)) class="peer sr-only">
                                        <span class="block w-11 h-6 rounded-full bg-slate-300 peer-checked:bg-indigo-600 transition"></span>
                                        <span class="absolute top-0.5 left-0.5 w-5 h-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <p class="text-xs text-slate-400 mt-2">{{ __('Chat messages always show a badge in the top bar.') }}</p>
                        <div class="flex justify-end pt-4">
                            <x-primary-button>✓ {{ __('Save') }}</x-primary-button>
                        </div>
                    </form>
                </section>

                {{-- ===== System ===== --}}
                <div x-show="tab === 'system'" x-cloak class="space-y-6">
                    <section class="{{ $card }}">
                        <h2 class="text-lg font-bold text-slate-900 mb-4">{{ __('Language') }}</h2>
                        <div class="flex gap-2">
                            <a href="{{ route('lang.switch', 'km') }}" class="px-4 py-2 rounded-xl text-sm font-semibold {{ app()->getLocale() === 'km' ? 'bg-indigo-600 text-white' : 'ring-1 ring-slate-200 text-slate-700 hover:bg-slate-50' }}">ខ្មែរ (KH)</a>
                            <a href="{{ route('lang.switch', 'en') }}" class="px-4 py-2 rounded-xl text-sm font-semibold {{ app()->getLocale() === 'en' ? 'bg-indigo-600 text-white' : 'ring-1 ring-slate-200 text-slate-700 hover:bg-slate-50' }}">English (EN)</a>
                        </div>
                    </section>

                    @if(in_array($user->role, ['teacher', 'admin'], true))
                        <section class="{{ $card }}">
                            <h2 class="text-lg font-bold text-slate-900 mb-1">{{ __('Storage') }}</h2>
                            <p class="text-sm text-slate-500 mb-3">{{ __('Used :used of :total by your lesson files and attachments.', ['used' => $gb($storageUsed), 'total' => $gb($storageQuota)]) }}</p>
                            <div class="w-full h-3 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full rounded-full bg-indigo-600" style="width: {{ max($storagePct, $storageUsed > 0 ? 1 : 0) }}%"></div>
                            </div>
                        </section>
                    @endif

                    <section class="{{ $card }} flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <h2 class="font-bold text-slate-900">{{ __('Reset display settings') }}</h2>
                            <p class="text-sm text-slate-500">{{ __('Clear the saved theme and font size on this device and reload.') }}</p>
                        </div>
                        <button type="button" onclick="try { localStorage.removeItem('theme'); localStorage.removeItem('fontSize'); } catch (e) {} location.reload();"
                                class="px-4 py-2 rounded-xl ring-1 ring-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50 shrink-0">{{ __('Reset') }}</button>
                    </section>

                    <section class="{{ $card }}">
                        <h2 class="font-bold text-slate-900 mb-1">{{ __('About') }}</h2>
                        <p class="text-sm text-slate-500">eLearn · Laravel {{ app()->version() }}</p>
                        <p class="text-xs text-slate-400 mt-2">{{ __('Need help?') }} <a href="{{ route('pages.help') }}" class="text-indigo-600 hover:underline">{{ __('Help Center') }}</a></p>
                    </section>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
