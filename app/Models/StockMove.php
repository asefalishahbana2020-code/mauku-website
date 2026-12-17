<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMove extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['date' => 'date', 'qty' => 'float', 'unit_cost' => 'float'];

    public const TYPES = ['masuk' => 'Stok masuk', 'treatment' => 'Dipakai layanan', 'manual' => 'Pemakaian lain', 'opname' => 'Selisih opname', 'batal' => 'Nota dibatalkan'];

    public function material()
    {
        return $this->belongsTo(Material::class);
    }
}
