<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollSlip extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['loan_auto' => 'boolean'];

    public function run()
    {
        return $this->belongsTo(PayrollRun::class, 'run_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
