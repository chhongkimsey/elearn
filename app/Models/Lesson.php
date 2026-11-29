<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lesson extends Model
{
    use HasFactory;

    protected $fillable = [
        'section_id',
        'title',
        'description',
        'content_type',
        'content_url',
        'duration',
        'order_sort',
    ];

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function attachments()
    {
        return $this->hasMany(LessonAttachment::class);
    }

    /** Quiz របស់មេរៀននេះ (ត្រូវជាប់ទើបបានទៅមេរៀនបន្ទាប់) */
    public function quiz()
    {
        return $this->hasOne(Quiz::class);
    }

    public function comments()
    {
        return $this->hasMany(LessonComment::class)->latest();
    }
}