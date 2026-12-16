<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkSchedule extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['is_off' => 'boolean'];
}
