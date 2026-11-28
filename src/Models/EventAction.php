<?php

namespace Comhon\CustomAction\Models;

use Database\Factories\EventActionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $name
 * @property int $event_listener_id
 * @property-read EventListener $eventListener
 */
class EventAction extends Action
{
    /** @use HasFactory<EventActionFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'custom_event_actions';

    public function getContextClass(): string
    {
        return $this->eventListener->getEventClass();
    }

    /**
     * @return BelongsTo<EventListener, $this>
     */
    public function eventListener(): BelongsTo
    {
        return $this->belongsTo(EventListener::class);
    }
}
