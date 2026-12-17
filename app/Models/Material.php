<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Bahan habis pakai (minyak pijat, masker, krim, dll). Stok = jumlah semua mutasi. */
class Material extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['active' => 'boolean', 'min_stock' => 'float', 'cost' => 'float'];

    public function moves()
    {
        return $this->hasMany(StockMove::class);
    }

    public function stock(): float
    {
        return round((float) $this->moves()->sum('qty'), 2);
    }
}
