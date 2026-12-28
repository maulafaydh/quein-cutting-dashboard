<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CutSize extends Model
{
    use HasFactory;

    protected $fillable = [
        'cut_id',
        'size',
        'ratio',
        'qty_komponen',
    ];

    protected function casts(): array
    {
        return [
            'ratio' => 'integer',
            'qty_komponen' => 'integer',
        ];
    }

    public function cut(): BelongsTo
    {
        return $this->belongsTo(Cut::class);
    }

    public function getTotalQtyAttribute(): int
    {
        return (int) $this->ratio * (int) $this->qty_komponen * (int) ($this->cut?->qty_layer ?? 0);
    }
}
