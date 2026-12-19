<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'trx_date' => 'date', 'voided_at' => 'datetime', 'subtotal' => 'integer', 'discount' => 'integer', 'tax_total' => 'integer',
        'topup_total' => 'integer', 'total' => 'integer', 'paid' => 'integer', 'change_amount' => 'integer',
        'promo_discount' => 'integer', 'cashback' => 'integer',
    ];

    public const METHODS = ['tunai' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS', 'saldo' => 'Saldo'];

    public function items()
    {
        return $this->hasMany(TransactionItem::class)->orderBy('id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function taxes()
    {
        return $this->hasMany(TransactionTax::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function cashier()
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function voidedBy()
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'referrer_id')->withTrashed();
    }
}
