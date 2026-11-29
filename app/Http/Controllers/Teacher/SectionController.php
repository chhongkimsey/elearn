<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Section;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SectionController extends Controller
{
    public function store(Request $request, Course $course)
    {
        abort_unless($course->isOwnedBy(auth()->user()), 403);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
        ]);

        $validated['order_sort'] = ($course->sections()->max('order_sort') ?? 0) + 1;
        $course->sections()->create($validated);

        return back()->with('success', __('Section created successfully!'));
    }

    /**
     * កែចំណងជើងជំពូក
     */
    public function update(Request $request, Section $section)
    {
        $this->authorizeOwner($section);

        $section->update($request->validate([
            'title' => 'required|string|max:255',
        ]));

        return back()->with('success', __('Section updated.'));
    }

    /**
     * លុបជំពូក រួមទាំងមេរៀន និងឯកសារទាំងអស់ក្នុងជំពូកនោះ
     */
    public function destroy(Section $section)
    {
        $this->authorizeOwner($section);

        $section->load('lessons.attachments');
        foreach ($section->lessons as $lesson) {
            LessonController::deleteFiles($lesson);
        }

        // មេរៀន និង attachments ត្រូវលុបតាម FK cascade
        $section->delete();

        return back()->with('success', __('Section deleted.'));
    }

    /**
     * ប្តូរលំដាប់ជំពូក (ឡើង / ចុះ)
     */
    public function move(Request $request, Section $section)
    {
        $this->authorizeOwner($section);
        $request->validate(['direction' => 'required|in:up,down']);

        self::swapOrder($section->course->sections()->get(), $section, $request->direction);

        return back();
    }

    /**
     * ប្តូរទីតាំងធាតុមួយជាមួយធាតុជាប់គ្នា ហើយកំណត់ order_sort ជាលេខរៀង 1, 2, 3...
     */
    public static function swapOrder(Collection $siblings, Model $item, string $direction): void
    {
        $ordered = $siblings->values();
        $index = $ordered->search(fn ($s) => $s->is($item));
        $target = $direction === 'up' ? $index - 1 : $index + 1;

        if ($index === false || $target < 0 || $target >= $ordered->count()) {
            return;
        }

        $items = $ordered->all();
        [$items[$index], $items[$target]] = [$items[$target], $items[$index]];

        DB::transaction(function () use ($items) {
            foreach ($items as $position => $model) {
                $model->update(['order_sort' => $position + 1]);
            }
        });
    }

    private function authorizeOwner(Section $section): void
    {
        abort_unless($section->course->isOwnedBy(auth()->user()), 403);
    }
}
