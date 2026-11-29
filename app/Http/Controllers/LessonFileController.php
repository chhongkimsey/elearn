<?php

namespace App\Http\Controllers;

use App\Models\Lesson;
use App\Support\LessonStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * បម្រើឯកសារមេរៀន (វីដេអូ / PDF / ស្លាយ) ពី disk ឯកជន
 * តែអ្នកដែលមានសិទ្ធិចូលរៀនវគ្គប៉ុណ្ណោះ។
 */
class LessonFileController extends Controller
{
    public function show(Request $request, Lesson $lesson)
    {
        abort_if($lesson->content_type === 'video_link', 404);

        $course = $lesson->section?->course;
        abort_unless($course && $course->canBeAccessedBy(Auth::user()), 403);

        $disk = LessonStorage::diskFor($lesson->content_url);
        abort_unless($disk, 404);

        $absolutePath = Storage::disk($disk)->path($lesson->content_url);
        $filename = str($lesson->title)->slug() . '.' . pathinfo($lesson->content_url, PATHINFO_EXTENSION);

        // ?download=1 → ទាញយក; ធម្មតា → បង្ហាញក្នុង browser (វីដេអូគាំទ្រ Range សម្រាប់ seek)
        if ($request->boolean('download')) {
            return response()->download($absolutePath, $filename);
        }

        return response()->file($absolutePath, [
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
