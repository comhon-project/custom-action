<?php

declare(strict_types=1);

namespace App\Actions;

use Comhon\CustomAction\Actions\CallableManuallyTrait;
use Comhon\CustomAction\Actions\InteractWithSettingsTrait;
use Comhon\CustomAction\Contracts\CustomActionInterface;

/**
 * Action that uses InteractWithSettingsTrait while its parent uses InteractWithContextTrait.
 */
class SettingsInChildAction extends ContextOnlyParentAction implements CustomActionInterface
{
    use CallableManuallyTrait,
        InteractWithSettingsTrait;

    public static function getSettingsSchema(?string $eventClassContext = null): array
    {
        return [
            'text' => ['nullable', 'string'],
        ];
    }

    public static function getLocalizedSettingsSchema(?string $eventClassContext = null): array
    {
        return [
            'localized_text' => ['nullable', 'string'],
        ];
    }

    public function handle(): void
    {
        //
    }
}
