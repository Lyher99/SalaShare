<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name_en', 'name_km'])]
class Faculty extends Model
{
    public function majors(): HasMany
    {
        return $this->hasMany(Major::class);
    }
}
