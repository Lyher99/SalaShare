<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['material_id', 'created_at'])]
class DownloadLog extends Model
{
    public $timestamps = false;
}
