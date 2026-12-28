<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PanelInspectionRow extends Model
{
    protected $fillable = [
        'cut_id',
        'size_label',
        'panel_master_id',
        'panel_name',
        'qty_inspect',
        'qty_inspect_manual',
    ];

    protected $casts = [
        'qty_inspect' => 'integer',
        'qty_inspect_manual' => 'boolean',
    ];

    public function cut(): BelongsTo
    {
        return $this->belongsTo(Cut::class);
    }

    public function panelMaster(): BelongsTo
    {
        return $this->belongsTo(PanelMaster::class);
    }

    public function defects(): HasMany
    {
        return $this->hasMany(PanelInspectionDefect::class, 'panel_inspection_row_id');
    }
}
