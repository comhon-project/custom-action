<?php

namespace Comhon\CustomAction\Exceptions;

use Comhon\CustomAction\Models\EventListener;

class InvalidEventTypeException extends \Exception
{
    public function __construct(public EventListener $eventListener)
    {
        $class = get_class($eventListener);
        $this->message = "Invalid event {$this->eventListener->event} on model $class with id {$this->eventListener->id}";
    }
}
