<?php

namespace App\Http\Controllers;

use App\Models\Lesson;
use App\Models\LessonAttachment;
use App\Models\User;
use App\Support\LessonStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * ទំព័រការកំណត់ (Settings) — យកលំនាំពី Sarona LMS (teams-lms)
 * Tabs៖ Profile · Security · Appearance · Notifications · System
 */
class SettingsController extends Controller
{
    // ទំហំផ្ទុកអតិបរមាសម្រាប់គ្រូម្នាក់ (បង្ហាញក្នុង tab System)
    public const STORAGE_QUOTA = 5 * 1024 * 1024 * 1024; // 5 GB

    public function index(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        return view('settings.index', [
            'user' => $user,
            'storageUsed' => in_array($user->role, ['teacher', 'admin'], true) ? $this->storageUsedBy($user) : 0,
            'storageQuota' => self::STORAGE_QUOTA,
        ]);
    }

    /**
     * កែព័ត៌មានផ្ទាល់ខ្លួន៖ ឈ្មោះ អ៊ីមែល ទូរស័ព្ទ រូបភាព
     */
    public function updateProfile(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'name'  => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => 'nullable|string|max:30',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'remove_photo' => 'nullable|boolean',
        ]);

        if ($request->hasFile('photo') || $request->boolean('remove_photo')) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }
            $user->avatar = $request->hasFile('photo') ? $request->file('photo')->store('avatars', 'public') : null;
        }

        // ប្តូរអ៊ីមែល → ត្រូវផ្ទៀងផ្ទាត់ម្តងទៀត
        if ($data['email'] !== $user->email) {
            $user->email_verified_at = null;
        }

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
        ])->save();

        return redirect()->route('settings', ['tab' => 'profile'])->with('success', __('Profile updated!'));
    }

    /**
     * ចំណូលចិត្តការជូនដំណឹង
     */
    public function updatePreferences(Request $request)
    {
        /** @var User $user */
        $user = $request->user();
        $request->validate(['prefs' => 'nullable|array']);

        // Checkbox៖ មាន = true, មិនមាន = false
        $prefs = [];
        foreach (array_keys(User::DEFAULT_PREFERENCES) as $key) {
            $prefs[$key] = $request->boolean("prefs.$key");
        }

        $user->update(['preferences' => $prefs]);

        return redirect()->route('settings', ['tab' => 'notifications'])->with('success', __('Preferences saved!'));
    }

    /**
     * ទំហំឯកសារមេរៀន + ឯកសារភ្ជាប់ ក្នុងវគ្គរបស់គ្រូ (ទាំង disk ឯកជន និង public ចាស់)
     */
    private function storageUsedBy(User $user): int
    {
        $courseIds = $user->courses()->pluck('id');

        $paths = Lesson::whereHas('section', fn ($q) => $q->whereIn('course_id', $courseIds))
            ->where('content_type', '!=', 'video_link')->pluck('content_url')
            ->merge(LessonAttachment::whereHas('lesson.section', fn ($q) => $q->whereIn('course_id', $courseIds))->pluck('file_path'))
            ->filter();

        return (int) $paths->sum(function ($path) {
            $disk = LessonStorage::diskFor($path);

            return $disk ? Storage::disk($disk)->size($path) : 0;
        });
    }
}
