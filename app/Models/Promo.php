<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Promo extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['days' => 'array', 'scope_ids' => 'array', 'member_tier_ids' => 'array', 'member_only' => 'boolean',
        'active' => 'boolean', 'start_date' => 'date', 'end_date' => 'date', 'value' => 'float'];

    protected static function booted(): void
    {
        static::saving(function (Promo $p) {
            $p->code = $p->kind === 'kode' ? strtoupper(trim((string) $p->code)) : null;
        });
    }

    /** Bentuk array untuk Calc::promoAmount. */
    public function toCalc(): array
    {
        return [
            'id' => $this->id, 'name' => $this->name, 'code' => $this->code, 'discount_type' => $this->discount_type, 'value' => $this->value,
            'max_discount' => $this->max_discount, 'min_spend' => $this->min_spend,
            'start_date' => $this->start_date?->toDateString(), 'end_date' => $this->end_date?->toDateString(),
            'days' => $this->days ? implode(',', $this->days) : null, 'time_from' => $this->time_from, 'time_to' => $this->time_to,
            'scope' => $this->scope, 'scope_ids' => array_map('intval', $this->scope_ids ?? []),
            'member_only' => $this->member_only, 'member_tier_ids' => array_map('intval', $this->member_tier_ids ?? []),
        ];
    }

    public function label(): string
    {
        return $this->code ? $this->name.' ('.$this->code.')' : $this->name;
    }
}
