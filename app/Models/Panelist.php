<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Panelist extends Model
{
    use HasFactory;

    protected $fillable = [
        'full_name',
        'email',
        'access_code',
        'status',
    ];

    protected $hidden = [
        'access_code',
    ];

    public function rooms()
    {
        return $this->belongsToMany(Room::class, 'room_panelists')->withTimestamps();
    }
    public function evaluations()
    {
        return $this->hasMany(Evaluation::class);
    }
}