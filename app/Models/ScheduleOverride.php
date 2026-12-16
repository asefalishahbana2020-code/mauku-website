<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScheduleOverride extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['date' => 'date'];

    public const TYPES = ['libur' => 'Libur', 'cuti' => 'Cuti', 'izin' => 'Izin', 'sakit' => 'Sakit', 'masuk' => 'Jam khusus'];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
