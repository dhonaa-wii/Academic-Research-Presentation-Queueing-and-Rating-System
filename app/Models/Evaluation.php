<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Evaluation extends Model
{
    use HasFactory;

    protected $fillable = [
        'research_group_id',
        'panelist_id',
        'room_id',
        'total_score',
        'remarks',
        'evaluated_at',
    ];

    protected $casts = [
        'evaluated_at' => 'datetime',
    ];

    public function researchGroup()
    {
        return $this->belongsTo(ResearchGroup::class);
    }

    public function panelist()
    {
        return $this->belongsTo(Panelist::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function scores()
    {
        return $this->hasMany(EvaluationScore::class);
    }
}