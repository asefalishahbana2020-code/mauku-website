<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiReport extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['period_start' => 'date', 'period_end' => 'date', 'stats' => 'array', 'is_auto' => 'boolean', 'read_at' => 'datetime'];
}
