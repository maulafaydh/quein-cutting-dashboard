<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportCounter extends Model
{
    protected $primaryKey = ['factory_id', 'year'];

    public $incrementing = false;

    protected $fillable = [
        'factory_id',
        'year',
        'last_no',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'last_no' => 'integer',
        ];
    }

    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class);
    }
}
