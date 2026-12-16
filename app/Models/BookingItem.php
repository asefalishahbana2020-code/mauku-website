<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingItem extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['start_at' => 'datetime', 'end_at' => 'datetime', 'price' => 'integer'];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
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
