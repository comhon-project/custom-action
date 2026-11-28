<?php

namespace Comhon\CustomAction\Models;

use Comhon\CustomAction\Exceptions\InvalidActionTypeException;
use Comhon\CustomAction\Facades\CustomActionModelResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $type
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
abstract class Action extends Model
{
    abstract public function getContextClass(): string;

    /**
     * @return MorphOne<DefaultSetting, $this>
     */
    public function defaultSetting(): MorphOne
    {
        return $this->morphOne(DefaultSetting::class, 'action');
    }

    /**
     * @return MorphMany<ScopedSetting, $this>
     */
    public function scopedSettings(): MorphMany
    {
        return $this->morphMany(ScopedSetting::class, 'action');
    }

    public function getActionClass(): string
    {
        return CustomActionModelResolver::getClass($this->type)
            ?? throw new InvalidActionTypeException($this);
    }
}
