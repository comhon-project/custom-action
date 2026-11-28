<?php

namespace Comhon\CustomAction\Catalogs;

abstract class Catalog
{
    /**
     * @param  array<string>|\Closure(): array<string>  $getter  unique names, or a closure that returns them
     */
    final public function __construct(private array|\Closure $getter) {}

    /**
     * @return array<string>
     */
    final public function get(): array
    {
        return is_array($this->getter) ? $this->getter : ($this->getter)();
    }
}
