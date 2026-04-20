<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ResearchGroup extends Model
{
    use HasFactory;

    protected $fillable = [
        'presentation_setup_id',
        'project_title',
        'technical_adviser_name',
        'assigned_room_id',
        'queue_number',
        'scheduled_datetime',
        'actual_start_time',
        'actual_end_time',
        'adjusted_datetime',
        'presentation_status',
        'is_no_show',
        'registered_at',
    ];

    protected $casts = [
        'scheduled_datetime' => 'datetime',
        'actual_start_time' => 'datetime',
        'actual_end_time' => 'datetime',
        'adjusted_datetime' => 'datetime',
        'registered_at' => 'datetime',
        'is_no_show' => 'boolean',
    ];

    public function presentationSetup()
    {
        return $this->belongsTo(PresentationSetup::class);
    }

    public function assignedRoom()
    {
        return $this->belongsTo(Room::class, 'assigned_room_id');
    }

    public function room()
    {
        return $this->belongsTo(Room::class, 'assigned_room_id');
    }

    public function groupMembers()
    {
        return $this->hasMany(GroupMember::class);
    }

    public function evaluations()
    {
        return $this->hasMany(Evaluation::class);
    }

    public function leader()
    {
        return $this->hasOne(GroupMember::class)->where('is_leader', true);
    }
}