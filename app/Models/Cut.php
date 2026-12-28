<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cut extends Model
{
    use HasFactory;

    protected $fillable = [
        'report_id',
        'cut_no',
        'qty_layer',
        'inspect_qty',
        'inspect_qty_manual',
        'table_no',
        'width',
        'length',
        'surface_pass',
        'marker_ok',
    ];

    protected function casts(): array
    {
        return [
            'qty_layer' => 'integer',
            'inspect_qty' => 'integer',
            'inspect_qty_manual' => 'boolean',
            'width' => 'decimal:2',
            'length' => 'decimal:2',
            'surface_pass' => 'boolean',
            'marker_ok' => 'boolean',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function sizes(): HasMany
    {
        return $this->hasMany(CutSize::class);
    }

    public function lots(): HasMany
    {
        return $this->hasMany(SpreadingLot::class);
    }

    public function cutworkRows(): HasMany
    {
        return $this->hasMany(CutworkRow::class);
    }

    public function panelInspectionRows(): HasMany
    {
        return $this->hasMany(PanelInspectionRow::class);
    }

    /**
     * Total panel cut = qty_layer x SUM(ratio x qty_komponen) (BR-04)
     */
    public function calculateTotalPanel(): int
    {
        $sumRatioQty = $this->sizes->sum(function (CutSize $size) {
            return (int) $size->ratio * (int) $size->qty_komponen;
        });

        return (int) $this->qty_layer * $sumRatioQty;
    }
}
