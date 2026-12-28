<?php

namespace App\Models;

use App\Models\Traits\BelongsToFactory;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    use BelongsToFactory;

    protected $fillable = [
        'nik',
        'name',
        'factory_id',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
