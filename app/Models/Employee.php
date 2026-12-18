<?php

namespace App\Models;

use App\Support\Erp;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_therapist' => 'boolean', 'active' => 'boolean', 'att_anywhere' => 'boolean', 'joined_at' => 'date'];

    protected static function booted(): void
    {
        static::saving(fn (Employee $e) => $e->phone = Erp::phone($e->phone));
    }

    public function scopeTherapists($q)
    {
        return $q->where('active', true)->where('is_therapist', true)->orderBy('sort')->orderBy('name');
    }
}
