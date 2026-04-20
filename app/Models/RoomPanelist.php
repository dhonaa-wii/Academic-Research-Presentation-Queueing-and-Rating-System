<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomPanelist extends Model
{
    protected $fillable = [
        'room_id',
        'panelist_id',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function panelist(): BelongsTo
    {
        return $this->belongsTo(Panelist::class);
    }
}