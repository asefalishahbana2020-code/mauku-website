<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SurveyItem extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['rating' => 'integer'];

    public function therapist(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'therapist_id');
    }
}
