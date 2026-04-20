<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PresentationSetup extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'created_by',

        'presentation_date',
        'start_time',
        'end_time',

        'start_date',
        'end_date',
        'day_start_time',
        'day_end_time',
        'duration_per_group',

        'max_members_per_group',
        'requires_technical_adviser',
        'registration_status',
        'schedule_status',
    ];

    protected $casts = [
        'presentation_date' => 'date',
        'start_date' => 'date',
        'end_date' => 'date',
        'requires_technical_adviser' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function rooms()
    {
        return $this->hasMany(Room::class);
    }

    public function researchGroups()
    {
        return $this->hasMany(ResearchGroup::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function presentationDays()
    {
        return $this->hasMany(PresentationDay::class)->orderBy('schedule_date');
    }
}