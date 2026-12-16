<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['opened_at' => 'datetime', 'closed_at' => 'datetime', 'opening_cash' => 'integer', 'closing_cash' => 'integer', 'expected_cash' => 'integer'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public static function current(): ?self
    {
        return static::whereNull('closed_at')->latest('opened_at')->first();
    }
}
