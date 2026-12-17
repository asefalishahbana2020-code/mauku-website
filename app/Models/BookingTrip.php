<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Ongkos ojek home care (dipesan admin/kasir); tiap baris tercatat juga sebagai pengeluaran di Keuangan. */
class BookingTrip extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['cost' => 'integer'];

    public const LEGS = ['pergi' => 'Berangkat', 'pulang' => 'Pulang'];

    public const PROVIDERS = ['gojek' => 'Gojek', 'grab' => 'Grab', 'maxim' => 'Maxim', 'indrive' => 'inDrive', 'lainnya' => 'Lainnya'];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function cashEntry()
    {
        return $this->belongsTo(CashEntry::class);
    }
}
