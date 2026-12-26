<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['user_id', 'academic_year_id', 'scope_type', 'scope_id'])]
class TeacherAssignment extends Model
{
    public const SCOPES = [
        'faculty' => Faculty::class,
        'major' => Major::class,
        'subject' => Subject::class,
    ];

    public $timestamps = false;

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeTarget(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'scope_type', 'scope_id');
    }
}
