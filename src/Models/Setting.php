<?php

namespace Comhon\CustomAction\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $action_type
 * @property int $action_id
 * @property array<string, mixed> $settings
 * @property-read Action $action
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
abstract class Setting extends Model
{
    /**
     * @return MorphTo<Model, $this>
     */
    public function action(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return MorphMany<LocalizedSetting, $this>
     */
    public function localizedSettings(): MorphMany
    {
        return $this->morphMany(LocalizedSetting::class, 'localizable');
    }

    /**
     * get localized settings according given locale
     */
    public function getLocalizedSetting(?string $locale = null): ?LocalizedSetting
    {
        if ($locale) {
            $localizedSetting = $this->localizedSettings()->where('locale', $locale)->first();
            if ($localizedSetting) {
                return $localizedSetting;
            }
        }
        $appLocale = config('app.locale');
        if ($appLocale !== $locale) {
            $localizedSetting = $this->localizedSettings()->where('locale', $appLocale)->first();
            if ($localizedSetting) {
                return $localizedSetting;
            }
        }
        $fallbackLocale = config('app.fallback_locale');
        if ($fallbackLocale !== $locale && $fallbackLocale !== $appLocale) {
            $localizedSetting = $this->localizedSettings()->where('locale', $fallbackLocale)->first();
            if ($localizedSetting) {
                return $localizedSetting;
            }
        }

        return null;
    }
}
