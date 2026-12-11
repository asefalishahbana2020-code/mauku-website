<?php

namespace App\Models;

use App\Models\Concerns\Sortable;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use Sortable;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'home_care' => 'boolean'];
}
