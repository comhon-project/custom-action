<?php

namespace Comhon\CustomAction\Actions;

use Comhon\CustomAction\Exceptions\LocalizedSettingNotFoundException;
use Comhon\CustomAction\Exceptions\MissingSettingException;
use Comhon\CustomAction\Exceptions\UnresolvableScopedSettingException;
use Comhon\CustomAction\Facades\ContextScoper;
use Comhon\CustomAction\Models\Action;
use Comhon\CustomAction\Models\LocalizedSetting;
use Comhon\CustomAction\Models\Setting;
use Illuminate\Contracts\Translation\HasLocalePreference;

/**
 * @property Action $action
 */
trait InteractWithSettingsTrait
{
    protected ?Setting $setting = null;

    protected ?Setting $forcedSetting = null;

    protected ?LocalizedSetting $forcedLocalizedSetting = null;

    /**
     * @var array<string, LocalizedSetting|null>
     */
    private array $localizedSettingCache = [];

    /**
     * Get action setting: the scoped setting that matches the context, otherwise the default setting.
     *
     * @param  bool  $useCache  if true, cache setting for the action instance,
     *                          and get value from it if exists.
     *                          if false, the context cache is not used either.
     */
    public function getSetting(bool $useCache = true): Setting
    {
        if (isset($this->forcedSetting)) {
            return $this->forcedSetting;
        }

        if ($useCache && isset($this->setting)) {
            return $this->setting;
        }

        $action = $this->getActionModel();
        // context is only needed to select scoped settings, the action may not use InteractWithContextTrait
        // (phpstan analyses this trait only in classes that use both traits)
        // @phpstan-ignore function.alreadyNarrowedType
        $context = method_exists($this, 'getExposedContext') ? $this->getExposedContext(false, false, $useCache) : [];
        if (empty($context)) {
            $setting = $action->defaultSetting ?? throw new MissingSettingException($action, true);
        } else {
            // the context scoper may return a collection
            $possibleSettings = collect(ContextScoper::getScopedSettings($action, $context))->values()->all();

            $highestPriority = collect($possibleSettings)->max('priority');
            if (count($possibleSettings) > 1 && $highestPriority !== null) {
                $possibleSettings = array_filter(
                    $possibleSettings,
                    fn ($setting) => $setting->priority !== null && $setting->priority == $highestPriority
                );
            }
            $count = count($possibleSettings);

            $setting = match (true) {
                $count == 0 => $action->defaultSetting ?? throw new MissingSettingException($action, false),
                $count == 1 => reset($possibleSettings),
                method_exists($this, 'resolveScopedSettings') => $this->resolveScopedSettings($possibleSettings),
                default => throw new UnresolvableScopedSettingException($possibleSettings, get_class($this))
            };
        }

        if ($useCache) {
            $this->setting = $setting;
        }

        return $setting;
    }

    /**
     * @param  HasLocalePreference|array<string, mixed>|string|null  $locale  an array must contain a 'locale' or 'preferred_locale' key
     */
    public function getLocaleString(HasLocalePreference|array|string|null $locale): ?string
    {
        if ($locale instanceof HasLocalePreference) {
            $locale = $locale->preferredLocale();
        } elseif (is_array($locale)) {
            $locale = $locale['locale'] ?? $locale['preferred_locale'] ?? null;
        }

        return $locale;
    }

    /**
     * Get action localized setting according given locale
     *
     * If there is no localized settings found with given locale :
     * - if a fallback is given, it tries to find localized setting with given fallback locale
     * - if no fallback is given, it tries to find localized setting with application defined locales
     *
     * @param  bool  $useCache  if true, cache localized setting for the action instance,
     *                          and get value from it if exists.
     *                          if false, the setting and context caches are not used either.
     * @param  HasLocalePreference|array<string, mixed>|string|null  $locale
     * @param  HasLocalePreference|array<string, mixed>|string|null  $fallbackLocale
     */
    public function getLocalizedSetting(
        HasLocalePreference|array|string|null $locale = null,
        HasLocalePreference|array|string|null $fallbackLocale = null,
        bool $useCache = true
    ): ?LocalizedSetting {
        if (isset($this->forcedLocalizedSetting)) {
            return $this->forcedLocalizedSetting;
        }

        $locale = $this->getLocaleString($locale);
        $fallbackLocale = $this->getLocaleString($fallbackLocale);
        $locales = $fallbackLocale ? [$locale, $fallbackLocale] : [$locale];

        // setting is retrieved at most once, even without cache
        $setting = null;
        foreach ($locales as $i => $currentLocale) {
            $cached = $useCache ? ($this->localizedSettingCache[$currentLocale] ?? null) : null;
            if ($useCache && $cached && $cached->locale == $currentLocale) {
                return $cached;
            }
            $localizedSetting = $cached ?? ($setting ??= $this->getSetting($useCache))->getLocalizedSetting($currentLocale);

            if ($useCache) {
                $this->localizedSettingCache[$currentLocale] = $localizedSetting;
            }

            if ($localizedSetting && $localizedSetting->locale == $currentLocale) {
                return $localizedSetting;
            } elseif ($i == 1 && $localizedSetting) {
                // when there is a given fallback we don't keep application locale fallback
                $localizedSetting = null;
            }
        }

        return $localizedSetting;
    }

    /**
     * @see InteractWithSettingsTrait::getLocalizedSetting()
     *
     * throw an exception if there is no localized settings found
     *
     * @param  HasLocalePreference|array<string, mixed>|string|null  $locale
     * @param  HasLocalePreference|array<string, mixed>|string|null  $fallbackLocale
     */
    public function getLocalizedSettingOrFail(
        HasLocalePreference|array|string|null $locale = null,
        HasLocalePreference|array|string|null $fallbackLocale = null,
        bool $useCache = true
    ): LocalizedSetting {
        return $this->getLocalizedSetting($locale, $fallbackLocale, $useCache)
            ?? throw new LocalizedSettingNotFoundException(
                $this->getSetting($useCache),
                $this->getLocaleString($locale),
                $this->getLocaleString($fallbackLocale)
            );
    }

    /**
     * force the action to use given Setting.
     *
     * the function getSetting() will return the given Setting.
     */
    public function forceSetting(Setting $setting): void
    {
        $this->forcedSetting = $setting;
        // localized settings may have been cached from the previous setting
        $this->localizedSettingCache = [];
    }

    /**
     * Clear all the action cache (setting, localized settings and context). Forced settings are kept.
     */
    protected function clearActionCache(): void
    {
        $this->setting = null;
        $this->localizedSettingCache = [];
        // context cache exists only if the action uses InteractWithContextTrait
        // (phpstan analyses this trait only in classes that use both traits)
        // @phpstan-ignore function.alreadyNarrowedType
        if (property_exists($this, 'contextCache')) {
            $this->contextCache = [];
        }
    }
}
