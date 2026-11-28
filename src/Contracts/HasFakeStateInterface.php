<?php

namespace Comhon\CustomAction\Contracts;

interface HasFakeStateInterface
{
    /**
     * Return all values that may contain your state to build a context.
     *
     * @return array<mixed>
     */
    public static function getFakeStateSchema(): array;
}
