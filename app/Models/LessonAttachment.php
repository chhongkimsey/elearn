<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LessonAttachment extends Model
{
    protected $fillable = [
        'lesson_id',
        'name',
        'file_path',
        'file_type',
        'file_size',
    ];

    public function lesson()
    {
        return $this->belongsTo(Lesson::class);
    }

    // Helper បម្លែងទំហំ File ឱ្យមើលស្រួល (e.g. 2.4 MB)
    public function getFormattedSizeAttribute(): string
    {
        $bytes = $this->file_size;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' B';
    }
}