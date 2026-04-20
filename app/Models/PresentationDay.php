<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PresentationDay extends Model
{
    use HasFactory;

    protected $fillable = [
        'presentation_setup_id',
        'schedule_date',
        'planned_start_time',
        'planned_end_time',
        'actual_start_time',
        'actual_end_time',
        'day_status',
    ];

    protected $casts = [
        'schedule_date' => 'date',
    ];

    public function presentationSetup()
    {
        return $this->belongsTo(PresentationSetup::class);
    }
}