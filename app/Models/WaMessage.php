<?php

namespace App\Models;

use App\Services\Erp\Fraud;
use Illuminate\Database\Eloquent\Model;

class WaMessage extends Model
{
    public const UPDATED_AT = null;

    public const SENDERS = ['pelanggan' => 'Pelanggan', 'ai' => 'Asisten AI', 'staf' => 'CS', 'hp' => 'CS (dari HP)', 'survei' => 'Survei otomatis', 'struk' => 'Struk otomatis', 'saldo' => 'Cek saldo otomatis', 'referral' => 'Ajak Teman otomatis'];

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        // Anti-fraud: pesan yang menyebut rekening / e-wallet selain milik perusahaan ditandai
        static::created(fn (WaMessage $m) => Fraud::scanChat($m));
    }

    public function conversation()
    {
        return $this->belongsTo(WaConversation::class, 'conversation_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
