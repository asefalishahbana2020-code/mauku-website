<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PackageItem extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    public function treatment()
    {
        return $this->belongsTo(Treatment::class);
    }
}
