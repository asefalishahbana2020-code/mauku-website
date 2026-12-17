<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Kasbon karyawan; dicicil lewat potong gaji. */
class EmployeeLoan extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['date' => 'date'];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function repayments()
    {
        return $this->hasMany(LoanRepayment::class, 'loan_id');
    }

    public function remaining(): int
    {
        return max(0, (int) $this->amount - (int) $this->repayments()->sum('amount'));
    }
}
