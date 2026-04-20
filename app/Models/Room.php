<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    use HasFactory;

    protected $fillable = [
        'presentation_setup_id',
        'room_name',
        'room_status',
        'display_order',
        'actual_start_time',
    ];

    protected $casts = [
        'actual_start_time' => 'datetime',
    ];

    public function presentationSetup()
    {
        return $this->belongsTo(PresentationSetup::class);
    }

    public function researchGroups()
    {
        return $this->hasMany(ResearchGroup::class, 'assigned_room_id');
    }

    public function panelists()
    {
        return $this->belongsToMany(Panelist::class, 'room_panelists');
    }
}