<?php

namespace Comhon\CustomAction\Contracts;

use Comhon\CustomAction\Models\Action;

interface CallableFromEventInterface
{
    /**
     * The action is instantiated with these arguments when it is triggered from an event.
     */
    public function __construct(Action $action, CustomEventInterface $event);

    /**
     * @return mixed
     */
    public static function dispatch(mixed ...$arguments);

    public function getEvent(): CustomEventInterface;
}
