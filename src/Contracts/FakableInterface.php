<?php

namespace Comhon\CustomAction\Contracts;

interface FakableInterface
{
    /**
     * instanciate class with faked data
     *
     * @param  array<mixed>|null  $state
     */
    public static function fake(?array $state = null): static;
}
