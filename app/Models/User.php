<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'is_active', 'faculty_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const TEACHER = 'teacher';

    public const ADMIN = 'admin';

    public const FACULTY_ADMIN = 'faculty_admin';

    public const FACULTY_STAFF = 'faculty_staff';

    protected $attributes = ['role' => self::TEACHER, 'is_active' => true];

    public function isAdmin(): bool
    {
        return $this->role === self::ADMIN;
    }

    public function isTeacher(): bool
    {
        return $this->role === self::TEACHER;
    }

    public function managesFaculty(): bool
    {
        return in_array($this->role, [self::FACULTY_ADMIN, self::FACULTY_STAFF], true)
            && $this->managedFacultyIds() !== [];
    }

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    public function managedFaculties(): BelongsToMany
    {
        return $this->belongsToMany(Faculty::class);
    }

    /**
     * All faculty IDs this user is authorized to manage (supports multi-faculty admins / vice deans).
     *
     * @return list<int>
     */
    public function managedFacultyIds(): array
    {
        $ids = $this->relationLoaded('managedFaculties')
            ? $this->managedFaculties->pluck('id')->all()
            : $this->managedFaculties()->pluck('faculties.id')->all();

        if ($ids === [] && $this->faculty_id !== null) {
            $ids = [(int) $this->faculty_id];
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }
}
