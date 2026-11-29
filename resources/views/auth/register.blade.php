<x-guest-layout>
    <x-slot name="heading">{{ __('Account Registration') }}</x-slot>
    <x-slot name="subheading">{{ __('Fill in your details to create an account.') }}</x-slot>
    <x-slot name="wide"></x-slot>

    @php
        // ប្រអប់បញ្ចូល៖ hover (ស៊ុមចាស់បន្តិច) / focus (ស៊ុម teal + ring) — ពណ៌ក្រហមពេលមានកំហុស គ្រប់គ្រងដោយ Alpine (:class)
        $field = 'block w-full rounded-xl border-slate-300 bg-slate-50/60 py-2 px-3 text-sm shadow-sm placeholder-slate-400 transition hover:border-slate-400 focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15';
        $bad = '!border-red-400 !bg-red-50/40 hover:!border-red-500 focus:!border-red-500 focus:!ring-red-500/15';
        // ប្រអប់រួម (លេខកូដ+លេខ, ថ្ងៃ/ខែ/ឆ្នាំ)៖ ស៊ុមតែមួយ ផ្នែកខាងក្នុងគ្មានស៊ុម
        $group = 'flex items-stretch rounded-xl border border-slate-300 bg-slate-50/60 shadow-sm transition hover:border-slate-400 focus-within:bg-white focus-within:border-indigo-500 focus-within:ring-4 focus-within:ring-indigo-500/15';
        $bare = 'border-0 bg-transparent py-2 text-sm focus:ring-0';
        $eye = 'M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z';
        $eyeOff = 'M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21';
        $alertIcon = 'M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z';

        // ថ្ងៃកំណើតចាស់ (ពេល server ត្រឡប់ error) — ជា string ដើម្បីឱ្យ x-model ជ្រើស option ត្រូវ
        [$oldY, $oldM, $oldD] = preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', (string) old('birth_date'), $dm)
            ? [(string) (int) $dm[1], (string) (int) $dm[2], (string) (int) $dm[3]] : ['', '', ''];
        $months = collect(range(1, 12))->mapWithKeys(fn ($m) => [$m => \Illuminate\Support\Carbon::create(2000, $m, 1)->locale(app()->getLocale())->translatedFormat('M')]);
        $thisYear = (int) date('Y');

        // កំហុសពី server → បង្ហាញក្នុងកន្លែងដដែលជាមួយកំហុសពី browser
        $serverErrors = collect(['role', 'name', 'username', 'email', 'phone_number', 'birth_date', 'gender', 'password', 'password_confirmation'])
            ->mapWithKeys(fn ($f) => [$f => $errors->first($f) ?: ($f === 'phone_number' ? $errors->first('phone_code') : '')]);
        // ផ្នែកស្រេចចិត្ត៖ បើកស្រាប់ បើមានតម្លៃចាស់ ឬមានកំហុស
        $optionalOpen = old('phone_number') || old('birth_date') || old('gender')
            || $errors->hasAny(['phone_code', 'phone_number', 'birth_date', 'gender']);
    @endphp

    <form method="POST" action="{{ route('register') }}" novalidate
          x-data="registerForm({ dob: { y: @js($oldY), m: @js($oldM), d: @js($oldD) }, errors: @js($serverErrors), optional: @js($optionalOpen) })"
          @submit="if (!submitCheck()) $event.preventDefault()">
        @csrf

        <!-- សេចក្តីសង្ខេបកំហុស (ពេលចុច Create Account មានប្រអប់ខុស) -->
        <div x-show="showSummary && hasErrors" x-cloak role="alert"
             class="mb-5 flex items-start gap-2.5 p-3 rounded-xl bg-red-50 ring-1 ring-red-200 text-sm text-red-700">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $alertIcon }}"/></svg>
            <span>{{ __('Please fix the highlighted fields.') }}</span>
        </div>

        <!-- ប្រភេទគណនី៖ Student / Teacher -->
        <fieldset class="mb-5">
            <legend class="block font-semibold text-sm text-slate-700">{{ __('I want to') }}</legend>
            <div class="mt-1.5 grid grid-cols-2 gap-3">
                @foreach([
                    'student' => [__('Learn'), __('Join courses as a student'), 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422A12.083 12.083 0 0118.82 17.5L12 21l-6.82-3.5a12.083 12.083 0 01.66-6.922L12 14z'],
                    'teacher' => [__('Teach'), __('Create courses as a teacher'), 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
                ] as $value => [$title, $hint, $icon])
                    {{-- hover៖ ស៊ុម teal ស្រាល | selected៖ ស៊ុម teal + ផ្ទៃស្រាល + សញ្ញា ✓ | keyboard focus៖ ring --}}
                    <label class="relative flex items-center gap-2.5 p-2.5 rounded-xl ring-1 ring-slate-200 bg-white cursor-pointer select-none transition-all duration-200 ease-out
                                  hover:ring-indigo-300 hover:bg-slate-50 hover:shadow-sm active:scale-[0.99]
                                  has-[:checked]:ring-2 has-[:checked]:ring-indigo-600 has-[:checked]:bg-indigo-50/60
                                  has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-indigo-400 has-[:focus-visible]:ring-offset-2">
                        <input type="radio" name="role" value="{{ $value }}" class="peer sr-only" @checked(old('role', 'student') === $value)>
                        <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-500 flex items-center justify-center shrink-0 transition-colors duration-200 peer-checked:bg-indigo-600 peer-checked:text-white">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                        </span>
                        <span class="min-w-0 pr-4">
                            <span class="block text-sm font-bold text-slate-900">{{ $title }}</span>
                            <span class="hidden sm:block text-xs text-slate-500 truncate">{{ $hint }}</span>
                        </span>
                        <span class="absolute top-2 right-2 w-4 h-4 rounded-full bg-indigo-600 text-white flex items-center justify-center opacity-0 scale-50 transition-all duration-200 peer-checked:opacity-100 peer-checked:scale-100" aria-hidden="true">
                            <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="3.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </span>
                    </label>
                @endforeach
            </div>
            <x-input-error :messages="$errors->get('role')" class="mt-2" />
        </fieldset>

        <!-- ព័ត៌មានចាំបាច់ -->
        <div class="grid sm:grid-cols-2 gap-x-4 gap-y-4 items-start">
            @foreach([
                ['name', __('Full Name'), 'text', __('Your name'), 'autocomplete="name" maxlength="255" autofocus', __('Shown on your certificates.')],
                ['username', __('Username'), 'text', __('e.g. sokha.kim'), 'autocomplete="username" maxlength="30" autocapitalize="none" spellcheck="false"', __('Lowercase letters, numbers, . and _')],
            ] as [$f, $label, $type, $ph, $extra, $help])
                <div>
                    <label for="{{ $f }}" class="block font-semibold text-sm text-slate-700">{{ $label }} <span class="text-red-500" aria-hidden="true">*</span></label>
                    <input id="{{ $f }}" name="{{ $f }}" type="{{ $type }}" value="{{ old($f) }}" required {!! $extra !!}
                           placeholder="{{ $ph }}" class="mt-1.5 {{ $field }}" :class="errors.{{ $f }} && '{{ $bad }}'"
                           :aria-invalid="!!errors.{{ $f }}" aria-describedby="{{ $f }}-error"
                           @blur="onBlur('{{ $f }}')" @input="onInput('{{ $f }}')">
                    {{-- ជួរជំនួយ ↔ សារកំហុស នៅកន្លែងដដែល (កម្ពស់ស្មើ មិនរុញ layout) --}}
                    <p x-show="!errors.{{ $f }}" class="mt-1.5 text-xs leading-4 text-slate-500 truncate">{{ $help }}</p>
                    <p id="{{ $f }}-error" x-show="errors.{{ $f }}" x-cloak class="mt-1.5 flex items-start gap-1 text-xs leading-4 font-medium text-red-600">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $alertIcon }}"/></svg>
                        <span x-text="errors.{{ $f }}"></span>
                    </p>
                </div>
            @endforeach

            <!-- Email (ពេញទទឹង) -->
            <div class="sm:col-span-2">
                <label for="email" class="block font-semibold text-sm text-slate-700">{{ __('Email Address') }} <span class="text-red-500" aria-hidden="true">*</span></label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email"
                       placeholder="you@example.com" class="mt-1.5 {{ $field }}" :class="errors.email && '{{ $bad }}'"
                       :aria-invalid="!!errors.email" aria-describedby="email-error"
                       @blur="onBlur('email')" @input="onInput('email')">
                <p id="email-error" x-show="errors.email" x-cloak class="mt-1.5 flex items-start gap-1 text-xs leading-4 font-medium text-red-600">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $alertIcon }}"/></svg>
                    <span x-text="errors.email"></span>
                </p>
            </div>

            <!-- Password + Confirm (មានប៊ូតុងបិទ/បើកមើល) -->
            @foreach([
                ['id' => 'password', 'label' => __('Password'), 'ph' => __('At least 8 characters'), 'flag' => 'showPass'],
                ['id' => 'password_confirmation', 'label' => __('Confirm Password'), 'ph' => __('Re-enter your password'), 'flag' => 'showConfirm'],
            ] as $p)
                <div>
                    <label for="{{ $p['id'] }}" class="block font-semibold text-sm text-slate-700">{{ $p['label'] }} <span class="text-red-500" aria-hidden="true">*</span></label>
                    <div class="relative mt-1.5">
                        <input id="{{ $p['id'] }}" name="{{ $p['id'] }}" type="password" x-bind:type="{{ $p['flag'] }} ? 'text' : 'password'"
                               required minlength="8" autocomplete="new-password" placeholder="{{ $p['ph'] }}"
                               class="{{ $field }} pr-11" :class="errors.{{ $p['id'] }} && '{{ $bad }}'"
                               :aria-invalid="!!errors.{{ $p['id'] }}" aria-describedby="{{ $p['id'] }}-error"
                               @blur="onBlur('{{ $p['id'] }}')" @input="onInput('{{ $p['id'] }}')">
                        <button type="button" @click="{{ $p['flag'] }} = !{{ $p['flag'] }}"
                                class="absolute inset-y-0 right-0 px-3 text-slate-400 hover:text-slate-700 rounded-r-xl focus:outline-none focus-visible:text-indigo-600"
                                :aria-label="{{ $p['flag'] }} ? @js(__('Hide password')) : @js(__('Show password'))">
                            <svg x-show="!{{ $p['flag'] }}" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $eye }}"/></svg>
                            <svg x-show="{{ $p['flag'] }}" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $eyeOff }}"/></svg>
                        </button>
                    </div>
                    <p id="{{ $p['id'] }}-error" x-show="errors.{{ $p['id'] }}" x-cloak class="mt-1.5 flex items-start gap-1 text-xs leading-4 font-medium text-red-600">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $alertIcon }}"/></svg>
                        <span x-text="errors.{{ $p['id'] }}"></span>
                    </p>
                </div>
            @endforeach
        </div>

        <!-- ព័ត៌មានស្រេចចិត្ត (លាក់ជាលំនាំដើម ដើម្បីកុំឱ្យ form វែង) -->
        <div class="mt-5 rounded-xl ring-1 ring-slate-200">
            <button type="button" @click="optional = !optional" :aria-expanded="optional" aria-controls="optional-fields"
                    class="w-full flex items-center justify-between gap-3 px-3.5 py-2.5 text-left rounded-xl transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                <span class="text-sm font-semibold text-slate-700">{{ __('Additional Information (Optional)') }}</span>
                <svg class="w-4 h-4 text-slate-500 transition-transform duration-200" :class="optional && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
            </button>

            <div id="optional-fields" x-show="optional" x-cloak
                 x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                 class="px-3.5 pb-3.5">
                <div class="grid sm:grid-cols-2 gap-x-4 gap-y-4 pt-1 [&>*]:min-w-0">
                    <!-- Phone (លេខកូដ + លេខ ក្នុងប្រអប់តែមួយ) -->
                    <div class="sm:col-span-2">
                        <label for="phone_number" class="block font-semibold text-sm text-slate-700">{{ __('Phone Number') }}</label>
                        <div class="mt-1.5 {{ $group }}" :class="errors.phone_number && '{{ $bad }}'">
                            <select name="phone_code" aria-label="{{ __('Country code') }}" class="{{ $bare }} pl-3 pr-8 text-slate-700 rounded-l-xl">
                                @foreach($phoneCodes as $code)
                                    <option value="{{ $code }}" @selected(old('phone_code', '+855') === $code)>{{ $code }}</option>
                                @endforeach
                            </select>
                            <span class="w-px my-2.5 bg-slate-200"></span>
                            <input id="phone_number" name="phone_number" type="tel" inputmode="tel" value="{{ old('phone_number') }}" maxlength="15" autocomplete="tel-national"
                                   placeholder="12 345 678" class="{{ $bare }} flex-1 min-w-0 px-3 placeholder-slate-400 rounded-r-xl"
                                   :aria-invalid="!!errors.phone_number" aria-describedby="phone_number-error"
                                   @blur="onBlur('phone_number')" @input="onInput('phone_number')">
                        </div>
                        <p id="phone_number-error" x-show="errors.phone_number" x-cloak class="mt-1.5 flex items-start gap-1 text-xs leading-4 font-medium text-red-600">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $alertIcon }}"/></svg>
                            <span x-text="errors.phone_number"></span>
                        </p>
                    </div>

                    <!-- Date of Birth (ថ្ងៃ / ខែ / ឆ្នាំ ក្នុងប្រអប់តែមួយ) -->
                    <div>
                        <span class="block font-semibold text-sm text-slate-700">{{ __('Date of Birth') }}</span>
                        <input type="hidden" name="birth_date" :value="birthDate">
                        <div class="mt-1.5 {{ $group }}" :class="errors.birth_date && '{{ $bad }}'">
                            <select x-model="dob.d" @change="check('birth_date')" aria-label="{{ __('Day') }}" class="{{ $bare }} flex-1 min-w-0 pl-3 pr-6 bg-[right_0.35rem_center] rounded-l-xl">
                                <option value="">{{ __('Day') }}</option>
                                @foreach(range(1, 31) as $d)<option value="{{ $d }}">{{ $d }}</option>@endforeach
                            </select>
                            <span class="w-px my-2.5 bg-slate-200"></span>
                            <select x-model="dob.m" @change="check('birth_date')" aria-label="{{ __('Month') }}" class="{{ $bare }} flex-1 min-w-0 pl-2.5 pr-6 bg-[right_0.35rem_center]">
                                <option value="">{{ __('Month') }}</option>
                                @foreach($months as $m => $label)<option value="{{ $m }}">{{ $label }}</option>@endforeach
                            </select>
                            <span class="w-px my-2.5 bg-slate-200"></span>
                            <select x-model="dob.y" @change="check('birth_date')" aria-label="{{ __('Year') }}" class="{{ $bare }} flex-1 min-w-0 pl-2.5 pr-6 bg-[right_0.35rem_center] rounded-r-xl">
                                <option value="">{{ __('Year') }}</option>
                                @foreach(range($thisYear - 5, 1940) as $y)<option value="{{ $y }}">{{ $y }}</option>@endforeach
                            </select>
                        </div>
                        <p x-show="errors.birth_date" x-cloak class="mt-1.5 flex items-start gap-1 text-xs leading-4 font-medium text-red-600">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $alertIcon }}"/></svg>
                            <span x-text="errors.birth_date"></span>
                        </p>
                    </div>

                    <!-- Gender -->
                    <div>
                        <label for="gender" class="block font-semibold text-sm text-slate-700">{{ __('Gender') }}</label>
                        <select id="gender" name="gender" class="mt-1.5 {{ $field }} pr-8" :class="errors.gender && '{{ $bad }}'">
                            <option value="">{{ __('Choose gender') }}</option>
                            @foreach($genders as $g)
                                <option value="{{ $g }}" @selected(old('gender') === $g)>{{ __(ucfirst($g)) }}</option>
                            @endforeach
                        </select>
                        <p x-show="errors.gender" x-cloak class="mt-1.5 text-xs font-medium text-red-600" x-text="errors.gender"></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create Account (ពេញទទឹង) + Sign in -->
        <div class="mt-6 space-y-4">
            <button type="submit"
                    class="w-full inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white text-sm font-semibold shadow-md shadow-indigo-600/20 transition focus:outline-none focus-visible:ring-4 focus-visible:ring-indigo-500/30">
                {{ __('Create Account') }}
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
            </button>
            <p class="text-sm text-slate-500 text-center">
                {{ __('Already have an account?') }}
                <a href="{{ route('login') }}" class="font-semibold text-indigo-600 hover:underline focus:outline-none focus-visible:underline">{{ __('Sign in') }}</a>
            </p>
        </div>
    </form>

    <script>
        function registerForm({ dob, errors, optional }) {
            const msg = {
                required: @js(__('This field is required.')),
                usernameShort: @js(__('Username must be at least 3 characters.')),
                usernameChars: @js(__('Use only lowercase letters, numbers, dots and underscores.')),
                email: @js(__('Enter a valid email address.')),
                passwordShort: @js(__('Password must be at least 8 characters.')),
                mismatch: @js(__('The passwords do not match.')),
                phone: @js(__('Enter 6–15 digits.')),
                dobPartial: @js(__('Please choose day, month and year.')),
                dobInvalid: @js(__('This date does not exist.')),
            };
            const value = (form, name) => (form.querySelector(`[name="${name}"]`)?.value || '').trim();

            return {
                showPass: false, showConfirm: false,
                // កំហុសពី server → បង្ហាញសេចក្តីសង្ខេបភ្លាម
                showSummary: Object.values(errors).some(Boolean),
                dob, optional,
                errors: { name: '', username: '', email: '', password: '', password_confirmation: '', phone_number: '', birth_date: '', gender: '', ...errors },
                dirty: {}, submitted: false,
                get hasErrors() { return Object.values(this.errors).some(Boolean); },
                get birthDate() {
                    const { y, m, d } = this.dob;
                    return y && m && d ? `${y}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}` : '';
                },
                // ពិនិត្យប្រអប់មួយ (ពេលចាកចេញពីប្រអប់ / កំពុងវាយក្រោយធ្លាប់ខុស)
                check(name) {
                    const form = this.$root;
                    const v = value(form, name);
                    let e = '';
                    if (name === 'name') e = v ? '' : msg.required;
                    if (name === 'username') e = !v ? msg.required : v.length < 3 ? msg.usernameShort : /^[a-z0-9._]+$/.test(v) ? '' : msg.usernameChars;
                    if (name === 'email') e = !v ? msg.required : /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) ? '' : msg.email;
                    if (name === 'password') {
                        e = !v ? msg.required : v.length < 8 ? msg.passwordShort : '';
                    }
                    if (name === 'password_confirmation') e = !v ? msg.required : v === value(form, 'password') ? '' : msg.mismatch;
                    if (name === 'phone_number') e = !v || /^[0-9 ]{6,15}$/.test(v) ? '' : msg.phone;
                    if (name === 'birth_date') {
                        const { y, m, d } = this.dob;
                        const filled = [y, m, d].filter(Boolean).length;
                        e = filled === 0 || filled === 3 ? '' : msg.dobPartial;
                        if (filled === 3 && new Date(y, m - 1, d).getMonth() !== m - 1) e = msg.dobInvalid;
                    }
                    this.errors[name] = e;
                    return !e;
                },
                // កំពុងវាយ៖ សម្អាតកំហុសភ្លាមពេលកែត្រូវ — តែមិនបង្ហាញកំហុសថ្មីពេលទើបចាប់ផ្តើមវាយ
                onInput(name) {
                    if (name === 'username') {
                        const el = this.$root.querySelector('#username');
                        el.value = el.value.toLowerCase().replace(/\s/g, '');
                    }
                    this.dirty[name] = true;
                    if (this.errors[name] || this.submitted) this.check(name);
                    if (name === 'password' && this.dirty.password_confirmation) this.check('password_confirmation');
                },
                // ចាកចេញពីប្រអប់៖ ពិនិត្យតែប្រអប់ដែលបានវាយរួច (ចុចកាត់មិនបង្ហាញ "required" ទេ)
                onBlur(name) {
                    if (this.dirty[name] || this.submitted) this.check(name);
                },
                // ពេលចុច Create Account៖ ពិនិត្យទាំងអស់ បង្ហាញសេចក្តីសង្ខេប ហើយ focus ប្រអប់ខុសដំបូង (server នៅតែ validate ម្តងទៀត)
                submitCheck() {
                    this.submitted = true;
                    const fields = ['name', 'username', 'email', 'password', 'password_confirmation', 'phone_number', 'birth_date'];
                    fields.forEach((f) => this.check(f));
                    if (!this.hasErrors) return true;
                    this.showSummary = true;
                    if (this.errors.phone_number || this.errors.birth_date) this.optional = true;
                    const first = fields.find((f) => this.errors[f]);
                    this.$nextTick(() => this.$root.querySelector(first === 'birth_date' ? '#optional-fields select' : `#${first}`)?.focus());
                    return false;
                },
            };
        }
    </script>
</x-guest-layout>
