<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CutworkRow extends Model
{
    protected $fillable = [
        'cut_id',
        'size_label',
        'panel_master_id',
        'panel_name',
        'remark',
        'top_x',
        'top_y',
        'center_x',
        'center_y',
        'bottom_x',
        'bottom_y',
        'result',
    ];

    protected $casts = [
        'top_x' => 'integer',
        'top_y' => 'integer',
        'center_x' => 'integer',
        'center_y' => 'integer',
        'bottom_x' => 'integer',
        'bottom_y' => 'integer',
    ];

    public function cut(): BelongsTo
    {
        return $this->belongsTo(Cut::class);
    }

    public function panelMaster(): BelongsTo
    {
        return $this->belongsTo(PanelMaster::class);
    }
}
