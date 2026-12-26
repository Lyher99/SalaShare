<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'subject_id', 'only_academic_year_id', 'material_id', 'title', 'description', 'original_name', 'week', 'size', 'received', 'status'])]
class VideoUpload extends Model
{
    use HasUuids;

    public const CHUNK_BYTES = 4 * 1024 * 1024;

    protected $attributes = ['received' => 0, 'status' => 'receiving'];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function chunks(): int
    {
        return (int) ceil($this->size / self::CHUNK_BYTES);
    }

    public function directory(): string
    {
        return 'video-parts/'.$this->id;
    }
}
