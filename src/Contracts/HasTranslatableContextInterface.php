<?php

namespace Comhon\CustomAction\Contracts;

interface HasTranslatableContextInterface
{
    /**
     * Get translation keys of translatable context
     *
     * @return array<string, \Closure|string> translators (closure or translation key prefix) by context key
     */
    public static function getTranslatableContext(): array;
}
