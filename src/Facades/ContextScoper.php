<?php

namespace Comhon\CustomAction\Facades;

use Comhon\CustomAction\Contracts\ContextScoperInterface;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \Illuminate\Support\Collection<int, \Comhon\CustomAction\Models\EventListener>|array<int, \Comhon\CustomAction\Models\EventListener> getEventListeners(\Illuminate\Database\Eloquent\Builder<\Comhon\CustomAction\Models\EventListener> $query, array<string, mixed> $context)
 * @method static \Illuminate\Support\Collection<int, \Comhon\CustomAction\Models\ScopedSetting>|array<int, \Comhon\CustomAction\Models\ScopedSetting> getScopedSettings(\Comhon\CustomAction\Models\Action $action, array<string, mixed> $context)
 *
 * @see \Comhon\CustomAction\Context\ContextScoper
 */
class ContextScoper extends Facade
{
    protected static function getFacadeAccessor()
    {
        return ContextScoperInterface::class;
    }
}
