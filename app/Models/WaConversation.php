<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WaConversation extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['ai_paused' => 'boolean', 'needs_human' => 'boolean', 'notice_sent' => 'boolean',
        'handoff_at' => 'datetime', 'last_in_at' => 'datetime', 'last_msg_at' => 'datetime'];

    public function messages()
    {
        return $this->hasMany(WaMessage::class, 'conversation_id');
    }

    public function label(): string
    {
        return $this->name ?: '+'.$this->phone;
    }
}
