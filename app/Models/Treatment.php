<?php

namespace App\Models;

use App\Support\Erp;
use Illuminate\Database\Eloquent\Model;

/** Layanan ERP (harga & durasi). Harga hanya untuk admin/kasir, tidak tampil di website. */
class Treatment extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['active' => 'boolean', 'home_care' => 'boolean', 'price' => 'integer', 'home_price' => 'integer', 'duration_min' => 'integer'];

    /** Harga sesuai lokasi: home care memakai harga home care bila diisi. */
    public function priceFor(?string $location): int
    {
        return $location === 'home' && $this->home_price !== null ? (int) $this->home_price : (int) $this->price;
    }

    /** Label pilihan: "Nama · Rp salon / Rp home care". */
    public function priceLabel(): string
    {
        return $this->name.' · '.Erp::rp($this->price)
            .($this->home_care && $this->home_price !== null && (int) $this->home_price !== (int) $this->price ? ' / Home Care '.Erp::rp($this->home_price) : '');
    }

    public function materials()
    {
        return $this->hasMany(TreatmentMaterial::class);
    }

    public function category()
    {
        return $this->belongsTo(TreatmentCategory::class, 'category_id');
    }
}
