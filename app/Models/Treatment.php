<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Layanan ERP (harga & durasi). Harga hanya untuk admin/kasir, tidak tampil di website. */
class Treatment extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['active' => 'boolean', 'home_care' => 'boolean', 'price' => 'integer', 'duration_min' => 'integer'];

    public function materials()
    {
        return $this->hasMany(TreatmentMaterial::class);
    }

    public function category()
    {
        return $this->belongsTo(TreatmentCategory::class, 'category_id');
    }
}
