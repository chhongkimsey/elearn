<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Certificate extends Model
{
    protected $fillable = ['user_id', 'course_id', 'code', 'issued_at'];

    protected $casts = [
        'issued_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * លេខកូដវិញ្ញាបនបត្រ — រូបមន្តដូចកំណែចាស់ ដើម្បីឱ្យ PDF ដែលបានទាញយករួច នៅតែផ្ទៀងផ្ទាត់បាន
     */
    public static function codeFor(int $userId, int $courseId): string
    {
        return 'CERT-' . strtoupper(substr(md5($userId . '-' . $courseId), 0, 10));
    }
}
