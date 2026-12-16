<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['active' => 'boolean'];

    public function items()
    {
        return $this->hasMany(PackageItem::class);
    }
}
