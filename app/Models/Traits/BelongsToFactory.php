<?php

namespace App\Models\Traits;

use App\Models\Factory;
use App\Models\Scopes\FactoryScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

trait BelongsToFactory
{
    /**
     * Boot the BelongsToFactory trait for a model.
     */
    protected static function bootBelongsToFactory(): void
    {
        static::addGlobalScope(new FactoryScope);

        static::creating(function ($model) {
            if (empty($model->factory_id) && Auth::check() && Auth::user()->factory_id) {
                $model->factory_id = Auth::user()->factory_id;
            }
        });
    }

    /**
     * Get the factory that owns the model.
     */
    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class);
    }
}
