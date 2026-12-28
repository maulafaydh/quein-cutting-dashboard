<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportArtworkPanel extends Model
{
    protected $fillable = [
        'report_id',
        'panel_master_id',
        'panel_name',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function panelMaster(): BelongsTo
    {
        return $this->belongsTo(PanelMaster::class);
    }
}
