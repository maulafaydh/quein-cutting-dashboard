<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AqlRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'min_qty',
        'max_qty',
        'sample_size',
    ];

    protected function casts(): array
    {
        return [
            'min_qty' => 'integer',
            'max_qty' => 'integer',
            'sample_size' => 'integer',
        ];
    }
}
