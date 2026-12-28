<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpreadingLot extends Model
{
    use HasFactory;

    protected $fillable = [
        'cut_id',
        'lot_no',
        'moisture_result',
    ];

    public function cut(): BelongsTo
    {
        return $this->belongsTo(Cut::class);
    }

    public function rolls(): HasMany
    {
        return $this->hasMany(SpreadingRoll::class, 'lot_id');
    }
}
