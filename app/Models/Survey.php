<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Survei kepuasan lewat WhatsApp untuk satu nota (nilai per layanan/terapis di SurveyItem). */
class Survey extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['due_at' => 'datetime', 'sent_at' => 'datetime', 'scored_at' => 'datetime', 'done_at' => 'datetime', 'handled_at' => 'datetime', 'min_rating' => 'integer'];

    public const STATUSES = ['antre' => 'Menunggu dikirim', 'terkirim' => 'Menunggu jawaban', 'dinilai' => 'Sudah dinilai', 'selesai' => 'Selesai', 'gagal' => 'Gagal kirim', 'batal' => 'Tidak dikirim'];

    public function items(): HasMany
    {
        return $this->hasMany(SurveyItem::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function isLow(): bool
    {
        return $this->min_rating !== null && $this->min_rating <= 3;
    }
}
