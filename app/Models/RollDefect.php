<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RollDefect extends Model
{
    use HasFactory;

    protected $fillable = [
        'roll_id',
        'defect_code_id',
    ];

    public function roll(): BelongsTo
    {
        return $this->belongsTo(SpreadingRoll::class, 'roll_id');
    }

    public function defectCode(): BelongsTo
    {
        return $this->belongsTo(DefectCode::class);
    }
}
