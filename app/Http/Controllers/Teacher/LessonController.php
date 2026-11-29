<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\Section;
use App\Support\CourseNotifier;
use App\Support\LessonStorage;
use Illuminate\Http\Request;

class LessonController extends Controller
{
    // ប្រភេទឯកសារដែលអនុញ្ញាតតាមប្រភេទមេរៀន
    private const MIMES = [
        'video_file' => 'mp4,webm,mov,m4v',
        'pdf'        => 'pdf',
        'slide'      => 'pdf,ppt,pptx',
    ];

    public function store(Request $request, Section $section)
    {
        $this->authorizeOwner($section);

        $validated = $this->validateLesson($request, requireFile: true);

        $lesson = $section->lessons()->create([
            'title'        => $validated['title'],
            'content_type' => $validated['content_type'],
            'content_url'  => $this->contentFrom($request),
            'duration'     => $this->durationSeconds($validated),
            'order_sort'   => ($section->lessons()->max('order_sort') ?? 0) + 1,
        ]);

        // ជូនដំណឹងសិស្សដែលបានចុះឈ្មោះ (តែវគ្គដែលបានផ្សព្វផ្សាយ)
        $course = $section->course;
        CourseNotifier::enrolledStudents(
            $course,
            'lesson',
            __('New lesson in ":course": :lesson', ['course' => $course->title, 'lesson' => $lesson->title]),
            route('student.learn', ['course' => $course->slug, 'lesson' => $lesson->id]),
        );

        return back()->with('success', __('Lesson added successfully!'));
    }

    /**
     * កែមេរៀន៖ ចំណងជើង រយៈពេល និង (ជាជម្រើស) ប្តូរវីដេអូ/ឯកសារ
     */
    public function update(Request $request, Lesson $lesson)
    {
        $this->authorizeOwner($lesson->section);

        // ប្តូរទៅប្រភេទឯកសារ ត្រូវតែ upload ឯកសារថ្មី បើពីមុនជា video_link
        $needsFile = $request->content_type !== 'video_link' && $lesson->content_type === 'video_link';
        $validated = $this->validateLesson($request, requireFile: $needsFile);

        $data = [
            'title'        => $validated['title'],
            'content_type' => $validated['content_type'],
            'duration'     => $this->durationSeconds($validated),
        ];

        $replacingFile = $request->hasFile('file_upload') || $validated['content_type'] === 'video_link';
        if ($replacingFile) {
            if ($lesson->content_type !== 'video_link') {
                LessonStorage::delete($lesson->content_url);
            }
            $data['content_url'] = $this->contentFrom($request);
        }

        $lesson->update($data);

        return back()->with('success', __('Lesson updated.'));
    }

    /**
     * លុបមេរៀន រួមទាំងឯកសារមេរៀន និងឯកសារភ្ជាប់
     */
    public function destroy(Lesson $lesson)
    {
        $this->authorizeOwner($lesson->section);

        self::deleteFiles($lesson);
        $lesson->delete();

        return back()->with('success', __('Lesson deleted.'));
    }

    /**
     * ប្តូរលំដាប់មេរៀនក្នុងជំពូក (ឡើង / ចុះ)
     */
    public function move(Request $request, Lesson $lesson)
    {
        $this->authorizeOwner($lesson->section);
        $request->validate(['direction' => 'required|in:up,down']);

        SectionController::swapOrder($lesson->section->lessons()->get(), $lesson, $request->direction);

        return back();
    }

    /**
     * លុបឯកសារទាំងអស់របស់មេរៀនមួយ (ប្រើពេលលុបមេរៀន ជំពូក ឬវគ្គ)
     */
    public static function deleteFiles(Lesson $lesson): void
    {
        if ($lesson->content_type !== 'video_link') {
            LessonStorage::delete($lesson->content_url);
        }

        foreach ($lesson->attachments as $attachment) {
            LessonStorage::delete($attachment->file_path);
        }
    }

    private function validateLesson(Request $request, bool $requireFile): array
    {
        $type = $request->input('content_type');
        $fileRule = ['nullable', 'file', 'max:102400'];
        if (isset(self::MIMES[$type])) {
            $fileRule[] = 'mimes:' . self::MIMES[$type];
            if ($requireFile) {
                $fileRule[0] = 'required';
            }
        }

        return $request->validate([
            'title'            => 'required|string|max:255',
            'content_type'     => 'required|in:video_link,video_file,pdf,slide',
            'video_link'       => 'nullable|url|required_if:content_type,video_link',
            'file_upload'      => $fileRule,
            'duration_minutes' => 'nullable|integer|min:0|max:1440',
        ]);
    }

    private function contentFrom(Request $request): string
    {
        return $request->content_type === 'video_link'
            ? $request->video_link
            : LessonStorage::store($request->file('file_upload'), 'lessons');
    }

    private function durationSeconds(array $validated): int
    {
        return (int) ($validated['duration_minutes'] ?? 0) * 60;
    }

    private function authorizeOwner(Section $section): void
    {
        abort_unless($section->course->isOwnedBy(auth()->user()), 403);
    }
}
