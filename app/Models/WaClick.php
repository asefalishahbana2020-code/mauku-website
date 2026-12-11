<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WaClick extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = ['is_mobile' => 'boolean', 'created_at' => 'datetime'];

    public const SOURCES = [
        'bar_bawah' => 'Tombol bawah',
        'menu' => 'Menu',
        'lainnya' => 'Lainnya',
    ];
}
