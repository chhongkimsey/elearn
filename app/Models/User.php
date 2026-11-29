<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $role
 * @property string|null $avatar
 * @property \Illuminate\Support\Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
#[Fillable(['name', 'username', 'email', 'phone', 'birth_date', 'gender', 'password', 'role', 'avatar', 'is_active', 'preferences'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    /**
     * ចំណូលចិត្តការជូនដំណឹង (លំនាំដើម) — កែបាននៅទំព័រ Settings
     */
    public const DEFAULT_PREFERENCES = [
        'notify_comments'       => true, // comment ថ្មីក្នុងការពិភាក្សាមេរៀន
        'notify_course_updates' => true, // មេរៀនថ្មី តេស្តថ្មី វគ្គត្រូវបានផ្សព្វផ្សាយ
        'notify_teaching'       => true, // (គ្រូ/Admin) សិស្សចុះឈ្មោះ លទ្ធផលតេស្ត ការស្នើសុំពិនិត្យ
    ];

    /**
     * តម្លៃលំនាំដើម — user ថ្មីសកម្ម (ដូច default ក្នុង DB)
     */
    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'preferences' => 'array',
            'birth_date' => 'date',
        ];
    }

    public function courses()
    {
        return $this->hasMany(Course::class, 'teacher_id');
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function enrolledCourses()
    {
        return $this->belongsToMany(Course::class, 'enrollments', 'user_id', 'course_id')->withTimestamps();
    }

    public function conversations()
    {
        return $this->belongsToMany(Conversation::class)->withPivot('last_read_at')->withTimestamps();
    }

    /**
     * ID វគ្គដែល user ពាក់ព័ន្ធ (បង្រៀន ឬចុះឈ្មោះរៀន)
     */
    public function courseIdsInvolved(): array
    {
        return Course::where('teacher_id', $this->id)->pluck('id')
            ->merge(Enrollment::where('user_id', $this->id)->pluck('course_id'))
            ->unique()->values()->all();
    }

    /**
     * អ្នកដែលអាច Chat ជាមួយបាន៖ អ្នកដែលរៀន ឬបង្រៀនវគ្គដូចគ្នា (Admin៖ គ្រប់គ្នា)
     */
    public function chatContacts()
    {
        if ($this->role === 'admin') {
            return User::whereKeyNot($this->id);
        }

        $courseIds = $this->courseIdsInvolved();

        return User::whereKeyNot($this->id)->where(function ($q) use ($courseIds) {
            $q->whereIn('id', Course::whereIn('id', $courseIds)->select('teacher_id'))
                ->orWhereIn('id', Enrollment::whereIn('course_id', $courseIds)->select('user_id'))
                ->orWhere('role', 'admin');
        });
    }

    public function canChatWith(User $other): bool
    {
        if ($other->is($this) || ! $other->is_active) {
            return false;
        }

        if ($this->role === 'admin' || $other->role === 'admin') {
            return true;
        }

        return $this->chatContacts()->whereKey($other->id)->exists();
    }

    /**
     * ចំនួនសារមិនទាន់អានសរុប (សម្រាប់ badge ក្នុង navbar)
     */
    public function unreadMessagesCount(): int
    {
        return Message::query()
            ->join('conversation_user as cu', function ($join) {
                $join->on('cu.conversation_id', '=', 'messages.conversation_id')
                    ->where('cu.user_id', '=', $this->id);
            })
            ->where('messages.user_id', '!=', $this->id)
            ->where(fn ($q) => $q->whereNull('cu.last_read_at')->orWhereColumn('messages.created_at', '>', 'cu.last_read_at'))
            ->count();
    }

    /**
     * អានចំណូលចិត្តមួយ — បើមិនទាន់កំណត់ ប្រើលំនាំដើម
     */
    public function preference(string $key): bool
    {
        return (bool) (($this->preferences ?? [])[$key] ?? (self::DEFAULT_PREFERENCES[$key] ?? true));
    }

    /** URL រូបភាព profile ឬ null (ប្រើអក្សរកាត់ឈ្មោះជំនួស) */
    public function avatarUrl(): ?string
    {
        return $this->avatar ? asset('storage/' . $this->avatar) : null;
    }
}
