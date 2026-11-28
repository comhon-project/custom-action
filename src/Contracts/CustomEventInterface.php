<?php

namespace Comhon\CustomAction\Contracts;

interface CustomEventInterface
{
    /**
     * Get actions that might be attached to event
     *
     * @return array<class-string<CustomActionInterface>>
     */
    public static function getAllowedActions(): array;
}
