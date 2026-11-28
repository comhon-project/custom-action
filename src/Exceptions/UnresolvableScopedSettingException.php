<?php

namespace Comhon\CustomAction\Exceptions;

use Comhon\CustomAction\Models\ScopedSetting;

class UnresolvableScopedSettingException extends RenderableException
{
    /**
     * @param  array<ScopedSetting>  $scopedSettings
     */
    public function __construct(public array $scopedSettings, public string $actionClass)
    {
        $ids = collect($scopedSettings)->pluck('id')->implode(', ');
        $this->message = "cannot resolve conflict between several scoped settings ($ids)";
    }
}
