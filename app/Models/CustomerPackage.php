<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerPackage extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['expires_on' => 'date'];

    public function items()
    {
        return $this->hasMany(CustomerPackageItem::class);
    }
}
