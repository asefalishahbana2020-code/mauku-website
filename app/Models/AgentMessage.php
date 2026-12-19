<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pesan di Grup Marketing: laporan & kerja otomatis agen AI, serta obrolan tim dengan agen. */
class AgentMessage extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['meta' => 'array'];

    public const KINDS = ['chat' => 'Pesan', 'report' => 'Laporan', 'work' => 'Kerja otomatis', 'alert' => 'Notifikasi'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
