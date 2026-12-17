<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollRun extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['period_from' => 'date', 'period_to' => 'date', 'paid_at' => 'datetime'];

    public function slips()
    {
        return $this->hasMany(PayrollSlip::class, 'run_id');
    }

    public function label(): string
    {
        return $this->period_from->translatedFormat('d M').' – '.$this->period_to->translatedFormat('d M Y');
    }
}
