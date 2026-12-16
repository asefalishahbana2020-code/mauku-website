<?php

namespace App\Models;

use App\Support\Erp;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = ['birth_date' => 'date', 'wa_opt_out' => 'boolean'];

    protected static function booted(): void
    {
        static::saving(fn (Customer $c) => $c->phone = Erp::phone($c->phone));
    }
}
