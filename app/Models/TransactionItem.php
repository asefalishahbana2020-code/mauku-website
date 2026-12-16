<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionItem extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['qty' => 'integer', 'price' => 'integer', 'discount' => 'integer', 'total' => 'integer',
        'commission_rate' => 'float', 'commission_base' => 'integer', 'commission_amount' => 'integer'];

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    public function therapist()
    {
        return $this->belongsTo(Employee::class, 'therapist_id');
    }

    public function treatment()
    {
        return $this->belongsTo(Treatment::class);
    }
}
