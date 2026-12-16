<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['amount' => 'integer'];

    public function label(): string
    {
        return Transaction::METHODS[$this->method] ?? $this->method;
    }
}
