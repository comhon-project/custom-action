<?php

declare(strict_types=1);

namespace App\Actions;

use Comhon\CustomAction\Actions\InteractWithContextTrait;
use Comhon\CustomAction\Contracts\ExposeContextInterface;
use Comhon\CustomAction\Contracts\FormatContextInterface;

/**
 * Parent action that uses InteractWithContextTrait without InteractWithSettingsTrait.
 */
abstract class ContextOnlyParentAction implements ExposeContextInterface, FormatContextInterface
{
    use InteractWithContextTrait;

    public function __construct(public string $name) {}

    public static function getContextSchema(): array
    {
        return [
            'name' => 'string',
        ];
    }

    public function formatContext(): array
    {
        return [
            'name' => $this->name,
        ];
    }
}
