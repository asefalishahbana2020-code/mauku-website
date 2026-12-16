<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionTax extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['rate' => 'float', 'inclusive' => 'boolean', 'base' => 'integer', 'amount' => 'integer'];
}
