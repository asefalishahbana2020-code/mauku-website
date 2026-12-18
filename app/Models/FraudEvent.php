<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FraudEvent extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = ['date' => 'date', 'approved' => 'boolean', 'amount' => 'integer'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }
}
