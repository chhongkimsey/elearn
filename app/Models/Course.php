<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Enrollment;

class Course extends Model
{
    protected $fillable = [
    'teacher_id',
    'category_id',
    'title',
    'slug',
    'description',
    'thumbnail',
    'status',
    'level',
    'outcomes',
    ];

    protected $casts = [
        'outcomes' => 'array',
    ];

    // កម្រិតវគ្គដែលអនុញ្ញាត
    public const LEVELS = ['beginner', 'intermediate', 'advanced'];

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function sections()
    {
        return $this->hasMany(Section::class)->orderBy('order_sort', 'asc');
    }

    public function lessons()
    {
        return $this->hasManyThrough(Lesson::class, Section::class);
    }
    public function enrollments()
    {
        return $this->hasMany(\App\Models\Enrollment::class);
    }

    public function students()
    {
        return $this->belongsToMany(\App\Models\User::class, 'enrollments');
    }
    public function reviews()
    {
        return $this->hasMany(\App\Models\CourseReview::class);
    }

    public function averageRating()
    {
        return round($this->reviews()->avg('rating') ?? 0, 1);
    }
    /** Quiz ចុងវគ្គ (មិនរាប់ Quiz តាមមេរៀន) */
    public function quiz()
    {
        return $this->hasOne(\App\Models\Quiz::class)->whereNull('lesson_id');
    }

    /** Quiz តាមមេរៀនទាំងអស់ក្នុងវគ្គ */
    public function lessonQuizzes()
    {
        return $this->hasMany(\App\Models\Quiz::class)->whereNotNull('lesson_id');
    }

    /**
     * ចំណុច "អ្វីដែលអ្នកនឹងរៀន"៖ យកពី column outcomes
     * បើទទេ — ទាញយកបន្ទាត់ដែលចាប់ផ្តើមដោយ "-" ឬ "•" ពី description
     */
    public function learningOutcomes(): array
    {
        if (! empty($this->outcomes)) {
            return array_values($this->outcomes);
        }

        preg_match_all('/^\s*[-•*]\s+(.+)$/mu', (string) $this->description, $matches);

        return array_slice(array_map('trim', $matches[1]), 0, 8);
    }

    /**
     * បំប្លែងអត្ថបទ textarea (មួយបន្ទាត់មួយចំណុច) → array
     */
    public static function parseOutcomes(?string $text): ?array
    {
        $lines = collect(preg_split('/\R/', (string) $text))
            ->map(fn ($l) => trim(ltrim(trim($l), '-•* ')))
            ->filter()
            ->take(8)
            ->values()
            ->all();

        return $lines ?: null;
    }

    /**
     * Scope៖ តែវគ្គដែលបានផ្សព្វផ្សាយ (published)
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    /**
     * តើ user អាចមើលវគ្គនេះបានទេ — វគ្គ draft មើលបានតែម្ចាស់ ឬ Admin
     */
    public function isVisibleTo(?User $user): bool
    {
        return $this->status === 'published'
            || $this->isOwnedBy($user)
            || $user?->role === 'admin';
    }

    /**
     * តើ user នេះជាគ្រូម្ចាស់វគ្គ ឬទេ
     */
    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && (int) $this->teacher_id === (int) $user->id;
    }

    /**
     * តើ user បានចុះឈ្មោះរៀនវគ្គនេះឬទេ
     */
    public function isEnrolledBy(?User $user): bool
    {
        return $user !== null && Enrollment::where('user_id', $user->id)
            ->where('course_id', $this->id)
            ->exists();
    }

    /**
     * Preview mode៖ ម្ចាស់វគ្គ ឬ Admin ដែលមិនបានចុះឈ្មោះ — មើលបាន តែមិនរក្សាទុកវឌ្ឍនភាព
     * (ម្ចាស់វគ្គតែងតែស្ថិតក្នុង Preview ទោះមានការចុះឈ្មោះចាស់ក៏ដោយ)
     */
    public function isPreviewFor(?User $user): bool
    {
        if ($user === null || ! $this->canBeAccessedBy($user)) {
            return false;
        }

        return $this->isOwnedBy($user) || ! $this->isEnrolledBy($user);
    }

    /**
     * អាចចូលរៀនបាន៖ សិស្ស/គ្រូដែលបានចុះឈ្មោះ, គ្រូម្ចាស់វគ្គ (Preview), ឬ Admin
     */
    public function canBeAccessedBy(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        if ($this->isOwnedBy($user) || $user->role === 'admin') {
            return true;
        }

        return Enrollment::where('user_id', $user->id)
            ->where('course_id', $this->id)
            ->exists();
    }
}
