<?php

namespace App\Console\Commands;

use App\Models\Lesson;
use App\Models\LessonAttachment;
use App\Support\LessonStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * ផ្លាស់ឯកសារមេរៀន និងឯកសារភ្ជាប់ពី disk 'public' (អ្នកណាក៏ទាញយកបាន)
 * ទៅ disk ឯកជន 'local' (ត្រូវពិនិត្យសិទ្ធិមុនបម្រើ)។ ផ្លូវឯកសារក្នុង DB មិនប្តូរទេ។
 */
class PrivatizeLessonFiles extends Command
{
    protected $signature = 'elearn:privatize-files {--dry-run : បង្ហាញតែអ្វីដែលនឹងផ្លាស់ មិនផ្លាស់ពិតទេ}';

    protected $description = 'Move lesson files and attachments from the public disk to the private disk';

    public function handle(): int
    {
        $public = Storage::disk(LessonStorage::LEGACY_DISK);
        $private = Storage::disk(LessonStorage::DISK);
        $dryRun = (bool) $this->option('dry-run');

        $paths = Lesson::where('content_type', '!=', 'video_link')->pluck('content_url')
            ->merge(LessonAttachment::pluck('file_path'))
            ->filter()
            ->unique();

        $moved = $skipped = $missing = 0;

        foreach ($paths as $path) {
            if ($private->exists($path)) {
                $skipped++;
                continue;
            }

            if (! $public->exists($path)) {
                $this->warn("Missing: {$path}");
                $missing++;
                continue;
            }

            $this->line(($dryRun ? '[dry-run] ' : '') . "Move: {$path}");

            if (! $dryRun) {
                $private->writeStream($path, $public->readStream($path));
                $public->delete($path);
            }
            $moved++;
        }

        $this->info(sprintf('%s %d file(s); %d already private; %d missing.', $dryRun ? 'Would move' : 'Moved', $moved, $skipped, $missing));

        return self::SUCCESS;
    }
}
