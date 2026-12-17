<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Catatan keuangan manual (pengeluaran, pemasukan lain, setor kas↔bank, prive, modal). */
class CashEntry extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['entry_date' => 'date'];

    public const TYPES = ['pengeluaran' => 'Pengeluaran', 'pemasukan' => 'Pemasukan lain', 'setor' => 'Pindah dana (kas ↔ bank)', 'prive' => 'Ambil pribadi (prive)', 'modal' => 'Tambah modal'];

    public const ACCOUNTS = ['kas' => 'Kas (tunai)', 'bank' => 'Bank'];

    public function category()
    {
        return $this->belongsTo(FinanceCategory::class);
    }
}
