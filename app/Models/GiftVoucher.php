<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GiftVoucher extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['expires_on' => 'date', 'redeemed_at' => 'datetime'];

    public function buyer()
    {
        return $this->belongsTo(Customer::class, 'buyer_customer_id');
    }

    public function redeemer()
    {
        return $this->belongsTo(Customer::class, 'redeemed_customer_id');
    }

    public function soldTransaction()
    {
        return $this->belongsTo(Transaction::class, 'sold_transaction_id');
    }
}
