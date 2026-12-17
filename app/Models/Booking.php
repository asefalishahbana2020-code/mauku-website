<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['date' => 'date', 'reminded_at' => 'datetime'];

    public const STATUSES = ['dipesan' => 'Dipesan', 'datang' => 'Datang', 'selesai' => 'Selesai', 'batal' => 'Batal', 'tidak_datang' => 'Tidak datang'];

    public const ACTIVE = ['dipesan', 'datang'];

    public function items()
    {
        return $this->hasMany(BookingItem::class)->orderBy('start_at');
    }

    public function trips()
    {
        return $this->hasMany(BookingTrip::class)->orderByDesc('leg');
    }

    /** Menit perjalanan sekali jalan (0 untuk di outlet). Jadwal terapis terkunci selama perjalanan. */
    public function travelMin(): int
    {
        return $this->location === 'home' ? (int) ($this->travel_min ?? Setting::get('erp_travel_min', 45)) : 0;
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function timeLabel(): string
    {
        $i = $this->items;
        if ($i->isEmpty()) {
            return '–';
        }

        return $i->min('start_at')->format('H:i').'–'.$i->max('end_at')->format('H:i');
    }
}
