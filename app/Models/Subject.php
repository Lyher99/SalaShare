<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['code', 'name_en', 'name_km'])]
class Subject extends Model
{
    public function majors(): BelongsToMany
    {
        return $this->belongsToMany(Major::class)->withPivot(['id', 'year', 'semester']);
    }
}
