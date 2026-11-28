<?php

namespace Comhon\CustomAction\Models;

use Comhon\CustomAction\Contracts\CustomEventInterface;
use Comhon\CustomAction\Exceptions\InvalidEventTypeException;
use Comhon\CustomAction\Facades\CustomActionModelResolver;
use Database\Factories\EventListenerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $event
 * @property string $name
 * @property array<string, mixed>|null $scope
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class EventListener extends Model
{
    /** @use HasFactory<EventListenerFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'custom_event_listeners';

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'scope' => 'array',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'scope',
    ];

    /**
     * @return HasMany<EventAction, $this>
     */
    public function eventActions(): HasMany
    {
        return $this->hasMany(EventAction::class, 'event_listener_id');
    }

    /**
     * @return class-string<CustomEventInterface>
     */
    public function getEventClass(): string
    {
        $eventClass = CustomActionModelResolver::getClass($this->event);
        if (! $eventClass || ! is_subclass_of($eventClass, CustomEventInterface::class)) {
            throw new InvalidEventTypeException($this);
        }

        return $eventClass;
    }
}
