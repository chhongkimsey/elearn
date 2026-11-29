<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /** លេខកូដប្រទេសសម្រាប់លេខទូរស័ព្ទ */
    public const PHONE_CODES = ['+855', '+66', '+84', '+856', '+65', '+60', '+1'];

    public const GENDERS = ['male', 'female', 'other'];

    /** ប្រភេទគណនីដែលអាចជ្រើសពេលចុះឈ្មោះ (admin មិនអាចជ្រើសបានទេ) */
    public const ROLES = ['student', 'teacher'];

    /**
     * ទំព័រចុះឈ្មោះ
     */
    public function create(): View
    {
        return view('auth.register', [
            'phoneCodes' => self::PHONE_CODES,
            'genders' => self::GENDERS,
        ]);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        // ឈ្មោះអ្នកប្រើ៖ តួអក្សរតូច (ជៀសវាង "Kim" និង "kim" ជាគណនីពីរ)
        $request->merge(['username' => strtolower(trim((string) $request->username))]);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9._]+$/', 'unique:'.User::class],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            // លេខទូរស័ព្ទ ថ្ងៃកំណើត ភេទ — ស្រេចចិត្ត
            'phone_code' => ['nullable', Rule::in(self::PHONE_CODES)],
            'phone_number' => ['nullable', 'string', 'regex:/^[0-9 ]{6,15}$/'],
            'birth_date' => ['nullable', 'date', 'after:1900-01-01', 'before:today'],
            'gender' => ['nullable', Rule::in(self::GENDERS)],
            'role' => ['nullable', Rule::in(self::ROLES)],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'username.regex' => __('Use only lowercase letters, numbers, dots and underscores.'),
            'phone_number.regex' => __('Enter 6–15 digits.'),
        ]);

        $phone = $request->filled('phone_number')
            ? ($request->phone_code ?: '+855').' '.preg_replace('/\s+/', ' ', trim($request->phone_number))
            : null;

        $user = User::create([
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'phone' => $phone,
            'birth_date' => $request->birth_date ?: null,
            'gender' => $request->gender ?: null,
            'role' => $request->input('role') ?: 'student',
            'password' => Hash::make($request->password),
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
