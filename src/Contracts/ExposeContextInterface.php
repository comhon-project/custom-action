<?php

namespace Comhon\CustomAction\Contracts;

interface ExposeContextInterface
{
    /**
     * Get event context schema
     *
     * @return array<string, mixed>
     */
    public static function getContextSchema(): array;
}
