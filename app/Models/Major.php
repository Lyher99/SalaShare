<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['faculty_id', 'name_en', 'name_km', 'program_years'])]
class Major extends Model
{
    public const DEFAULT_YEARS = 4;

    public const MAX_YEARS = 12;

    public const SEMESTERS = 2;

    protected $attributes = ['program_years' => self::DEFAULT_YEARS];

    protected function casts(): array
    {
        return ['program_years' => 'integer'];
    }

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class)->withPivot(['id', 'year', 'semester']);
    }
}
