<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InsightContentRevision extends Model
{
    protected $guarded = [];

    protected $casts = ['snapshot' => 'array'];
}
