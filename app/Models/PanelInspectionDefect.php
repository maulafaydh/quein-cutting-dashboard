<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PanelInspectionDefect extends Model
{
    protected $fillable = [
        'panel_inspection_row_id',
        'defect_code_id',
        'fabric_no',
    ];

    public function row(): BelongsTo
    {
        return $this->belongsTo(PanelInspectionRow::class, 'panel_inspection_row_id');
    }

    public function defectCode(): BelongsTo
    {
        return $this->belongsTo(DefectCode::class);
    }
}
