<?php

namespace Comhon\CustomAction\Contracts;

interface FormatContextInterface
{
    /**
     * format the context as you wish
     *
     * @return array<string, mixed>
     */
    public function formatContext(): array;
}
