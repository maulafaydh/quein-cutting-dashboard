<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpreadingRoll extends Model
{
    use HasFactory;

    protected $fillable = [
        'lot_id',
        'roll_no',
        'relax_started_at',
        'result',
        'note',
    ];

    public function lot(): BelongsTo
    {
        return $this->belongsTo(SpreadingLot::class, 'lot_id');
    }

    public function defects(): HasMany
    {
        return $this->hasMany(RollDefect::class, 'roll_id');
    }
}
