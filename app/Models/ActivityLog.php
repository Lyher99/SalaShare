<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'actor_name',
    'actor_role',
    'action',
    'target_type',
    'target_id',
    'summary',
    'metadata',
    'ip_address',
    'user_agent',
    'created_at',
])]
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * Action group prefixes exposed for filtering in the admin audit view.
     *
     * @var list<string>
     */
    public const GROUPS = [
        'auth',
        'material',
        'video',
        'user',
        'assignment',
        'academic_year',
        'catalog',
        'placement',
        'telegram',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
