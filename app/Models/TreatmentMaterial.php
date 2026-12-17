<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Resep: bahan yang terpakai per 1x layanan. */
class TreatmentMaterial extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['qty' => 'float'];

    public function material()
    {
        return $this->belongsTo(Material::class);
    }
}
