<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MembershipTier extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['cashback_rate' => 'float', 'active' => 'boolean'];
}
