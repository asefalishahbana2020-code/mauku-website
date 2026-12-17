<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    public const ACTIONS = ['buat' => 'Tambah', 'ubah' => 'Ubah', 'hapus' => 'Hapus'];

    protected $guarded = ['id'];

    protected $casts = ['changes' => 'array'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
