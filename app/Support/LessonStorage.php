<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * ទីតាំងរក្សាទុកឯកសារមេរៀន និងឯកសារភ្ជាប់។
 *
 * ឯកសារថ្មីទៅ disk ឯកជន ('local' = storage/app/private) ហើយបម្រើតាម controller
 * ដែលពិនិត្យសិទ្ធិចូលរៀន។ ឯកសារចាស់ដែលនៅលើ disk 'public' នៅតែប្រើបាន
 * រហូតដល់ run `php artisan elearn:privatize-files`។
 */
class LessonStorage
{
    public const DISK = 'local';

    public const LEGACY_DISK = 'public';

    public static function store(UploadedFile $file, string $folder): string
    {
        return $file->store($folder, self::DISK);
    }

    /**
     * រកមើលថាឯកសារស្ថិតនៅ disk ណា — ត្រឡប់ឈ្មោះ disk ឬ null បើរកមិនឃើញ
     */
    public static function diskFor(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        foreach ([self::DISK, self::LEGACY_DISK] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return $disk;
            }
        }

        return null;
    }

    /**
     * លុបឯកសារពីគ្រប់ disk (ទាំងថ្មី និងចាស់)
     */
    public static function delete(?string $path): void
    {
        if (! $path) {
            return;
        }

        Storage::disk(self::DISK)->delete($path);
        Storage::disk(self::LEGACY_DISK)->delete($path);
    }
}
