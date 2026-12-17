<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerFollowup extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['date' => 'date', 'last_visit' => 'date'];

    public const RESULTS = ['dihubungi' => 'Sudah dihubungi', 'mau_booking' => 'Mau booking', 'belum_tertarik' => 'Belum tertarik', 'nomor_salah' => 'Nomor salah / tidak aktif'];

    public const CHANNELS = ['wa' => 'WhatsApp', 'telepon' => 'Telepon', 'lainnya' => 'Lainnya'];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
