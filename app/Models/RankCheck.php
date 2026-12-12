<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RankCheck extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['top' => 'array', 'checked_at' => 'datetime', 'rating' => 'float'];

    public function keyword(): BelongsTo
    {
        return $this->belongsTo(RankKeyword::class, 'rank_keyword_id');
    }

    public function label(): string
    {
        return $this->position ? '#'.$this->position : 'Di luar 20 besar';
    }

    public function color(): string
    {
        return match (true) {
            $this->position !== null && $this->position <= 3 => 'success',
            $this->position !== null && $this->position <= 10 => 'warning',
            default => 'danger',
        };
    }
}
