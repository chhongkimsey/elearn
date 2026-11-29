<?php

namespace App\Http\Controllers;

use App\Models\Lesson;
use App\Models\LessonAttachment;
use App\Support\LessonStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class LessonAttachmentController extends Controller
{
    /**
     * គ្រូ Upload ឯកសារភ្ជាប់ជាមួយមេរៀន (តែគ្រូម្ចាស់វគ្គ ឬ Admin)
     */
    public function store(Request $request, Lesson $lesson)
    {
        $this->authorizeManage($lesson);

        $request->validate([
            'attachment' => 'required|file|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,txt,png,jpg,jpeg|max:20480', // អតិបរមា 20MB
        ]);

        $file = $request->file('attachment');

        // រក្សាទុកលើ disk ឯកជន ក្នុង folder attachments/{lesson_id}
        $path = LessonStorage::store($file, 'attachments/' . $lesson->id);

        $lesson->attachments()->create([
            'name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'file_type' => strtolower($file->getClientOriginalExtension()),
            'file_size' => $file->getSize(),
        ]);

        return back()->with('success', __('Attachment uploaded successfully!'));
    }

    /**
     * ទាញយក File — តែអ្នកដែលមានសិទ្ធិចូលរៀនវគ្គនេះ
     */
    public function download(LessonAttachment $attachment)
    {
        $course = $attachment->lesson->section->course;
        abort_unless($course->canBeAccessedBy(Auth::user()), 403);

        $disk = LessonStorage::diskFor($attachment->file_path);
        abort_unless($disk, 404, __('File does not exist on disk.'));

        return Storage::disk($disk)->download($attachment->file_path, $attachment->name);
    }

    /**
     * គ្រូលុប Attachment ចោលវិញ (តែគ្រូម្ចាស់វគ្គ ឬ Admin)
     */
    public function destroy(LessonAttachment $attachment)
    {
        $this->authorizeManage($attachment->lesson);

        LessonStorage::delete($attachment->file_path);
        $attachment->delete();

        return back()->with('success', __('Attachment deleted successfully!'));
    }

    /**
     * ពិនិត្យថា user ជាម្ចាស់វគ្គ ឬ Admin — បើមិនមែន 403
     */
    private function authorizeManage(Lesson $lesson): void
    {
        $user = Auth::user();
        $course = $lesson->section->course;

        abort_unless($course->isOwnedBy($user) || $user->role === 'admin', 403);
    }
}
