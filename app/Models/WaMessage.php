<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WaMessage extends Model
{
    public const UPDATED_AT = null;

    public const SENDERS = ['pelanggan' => 'Pelanggan', 'ai' => 'Asisten AI', 'staf' => 'CS', 'hp' => 'CS (dari HP)', 'survei' => 'Survei otomatis'];

    protected $guarded = ['id'];

    public function conversation()
    {
        return $this->belongsTo(WaConversation::class, 'conversation_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
