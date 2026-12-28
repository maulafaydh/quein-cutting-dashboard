<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class Buyer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Return active buyer names sorted by configured order then name.
     *
     * @return array<int, string>
     */
    public static function activeNames(): array
    {
        return static::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->pluck('name')
            ->all();
    }

    /**
     * Find exact active master buyer name (case-insensitive) or null if invalid.
     */
    public static function normalizeActive(?string $name): ?string
    {
        $clean = strtoupper(trim((string) $name));
        if ($clean === '') {
            return null;
        }

        return static::query()
            ->where('is_active', true)
            ->where('name', $clean)
            ->value('name');
    }

    /**
     * Check whether a buyer name exists in active master buyers.
     */
    public static function isValidActive(?string $name): bool
    {
        return static::normalizeActive($name) !== null;
    }

    /**
     * Validation exists rule scoped to active master buyers.
     */
    public static function existsRule(): Exists
    {
        return Rule::exists('buyers', 'name')->where('is_active', true);
    }
}
