<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerPackageItem extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    public function customerPackage()
    {
        return $this->belongsTo(CustomerPackage::class);
    }

    public function remaining(): int
    {
        return $this->qty_total - $this->qty_used;
    }
}
