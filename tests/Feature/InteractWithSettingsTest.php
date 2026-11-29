<?php

namespace Tests\Feature;

use App\Actions\ComplexManualAction;
use App\Actions\SettingsInChildAction;
use App\Actions\SettingsOnlyManualAction;
use App\Actions\SimpleManualAction;
use App\Models\User;
use Comhon\CustomAction\Context\ContextScoper;
use Comhon\CustomAction\Exceptions\LocalizedSettingNotFoundException;
use Comhon\CustomAction\Facades\ContextScoper as ContextScoperFacade;
use Comhon\CustomAction\Facades\CustomActionModelResolver;
use Comhon\CustomAction\Models\Action;
use Comhon\CustomAction\Models\DefaultSetting;
use Comhon\CustomAction\Models\LocalizedSetting;
use Comhon\CustomAction\Models\ManualAction;
use Comhon\CustomAction\Models\ScopedSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\SetUpWithModelRegistrationTrait;
use Tests\Support\Utils;
use Tests\TestCase;

class InteractWithSettingsTest extends TestCase
{
    use RefreshDatabase;
    use SetUpWithModelRegistrationTrait;

    private function getAssetPath(): string
    {
        return Utils::joinPaths(Utils::getTestPath('Data'), 'jc.jpeg');
    }

    #[DataProvider('provider_get_localized_setting')]
    public function test_get_localized_setting($paramLocale, $paramFallback, $appLocale, $appFallback, $expected)
    {
        App::setLocale($appLocale);
        App::setFallbackLocale($appFallback);

        DefaultSetting::factory()
            ->for(ManualAction::factory()->action(ComplexManualAction::class), 'action')
            ->has(LocalizedSetting::factory(['locale' => 'en']))
            ->has(LocalizedSetting::factory(['locale' => 'fr']))
            ->create();

        $action = new ComplexManualAction(User::factory()->create());

        $localizedSetting = $action->getLocalizedSetting($paramLocale, $paramFallback);
        if ($expected) {
            $this->assertNotNull($localizedSetting);
            $this->assertEquals($expected, $localizedSetting->locale);
        } else {
            $this->assertNull($localizedSetting);
        }

        if (! $expected) {
            $this->expectException(LocalizedSettingNotFoundException::class);
            if ($paramFallback) {
                $this->expectExceptionMessage("Localized setting for locale '{$paramLocale}' and for fallback '{$paramFallback}' not found");
            } elseif ($paramLocale) {
                $this->expectExceptionMessage("Localized setting for locale '{$paramLocale}' not found");
            } else {
                $this->expectExceptionMessage('Localized setting not found');
            }
        }
        $localizedSetting = $action->getLocalizedSettingOrFail($paramLocale, $paramFallback);
        $this->assertNotNull($localizedSetting);
        $this->assertEquals($expected, $localizedSetting->locale);
    }

    public static function provider_get_localized_setting()
    {
        return [
            [null, null, 'it', 'ch', null],
            ['en', null, 'it', 'ch', 'en'],
            ['it', null, 'es', 'ch', null],
            ['it', null, 'en', 'ch', 'en'],
            ['it', null, 'ch', 'fr', 'fr'],
            ['en', 'fr', 'ch', 'es', 'en'],
            ['it', 'fr', 'ch', 'es', 'fr'],
            ['it', 'es', 'en', 'fr', null], // if param fallback given, app locales must not be used
        ];
    }

    #[DataProvider('provider_get_locale_string')]
    public function test_get_locale_string($param, $expected)
    {
        ManualAction::factory()->action(ComplexManualAction::class)->create();

        $action = new SimpleManualAction(User::factory()->create());

        $this->assertEquals($expected, $action->getLocaleString($param));
    }

    public static function provider_get_locale_string()
    {
        return [
            [null, null],
            ['it', 'it'],
            [['foo' => 'it'], null],
            [['locale' => 'it'], 'it'],
            [['preferred_locale' => 'it'], 'it'],
            [(new User)->forceFill(['preferred_locale' => 'it']), 'it'],
        ];
    }

    public function test_get_setting_no_context()
    {
        ManualAction::factory()
            ->action(SimpleManualAction::class)
            ->withDefaultSettings()
            ->create();

        $action = new SimpleManualAction;
        $setting = $action->getSetting();
        $this->assertInstanceOf(DefaultSetting::class, $setting);

        // same instance must be returned
        $this->assertSame($setting, $action->getSetting());
    }

    public function test_missing_settings()
    {
        $actionModel = ManualAction::factory()
            ->action(SimpleManualAction::class)
            ->create();

        $this->expectExceptionMessage("missing default setting on action Comhon\CustomAction\Models\ManualAction with id '{$actionModel->id}'");
        $action = new SimpleManualAction;
        $action->getSetting();
    }

    public function test_force_settings()
    {
        ManualAction::factory()
            ->action(SimpleManualAction::class)
            ->create();

        $forcedSetting = ScopedSetting::factory()->make();
        $action = new SimpleManualAction;
        $action->forceSetting($forcedSetting);
        $setting = $action->getSetting();

        $this->assertSame($forcedSetting, $setting);

        // forced setting is kept when the action cache is cleared
        $this->callClearActionCache($action);
        $this->assertSame($forcedSetting, $action->getSetting());
    }

    public function test_get_setting_without_context_trait()
    {
        CustomActionModelResolver::register(['settings-only-manual-action' => SettingsOnlyManualAction::class]);
        ManualAction::factory()
            ->action(SettingsOnlyManualAction::class)
            ->withDefaultSettings(['text' => 'default'], ['en' => ['localized_text' => 'default']])
            ->create();

        $action = new SettingsOnlyManualAction;
        $setting = $action->getSetting();
        $this->assertInstanceOf(DefaultSetting::class, $setting);
        $this->assertEquals('default', $setting->settings['text']);
        $this->assertEquals('default', $action->getLocalizedSetting('en')->settings['localized_text']);
    }

    public function test_clear_action_cache()
    {
        ManualAction::factory()
            ->action(ComplexManualAction::class)
            ->withDefaultSettings(['text' => 'default'], ['en' => ['localized_text' => 'default']])
            ->withScopedSettings(['user.name' => 'doe'], ['text' => 'doe'], ['en' => ['localized_text' => 'doe']])
            ->create();

        $action = new ComplexManualAction(User::factory()->make(['name' => 'doe']));
        $this->assertEquals('doe', $action->getExposedContext()['user']['name']);
        $this->assertEquals('doe', $action->getSetting()->settings['text']);
        $this->assertEquals('doe', $action->getLocalizedSetting('en')->settings['localized_text']);

        // context, setting and localized setting stay cached until the action cache is cleared
        $action->user = User::factory()->make(['name' => 'smith']);
        $this->assertEquals('doe', $action->getExposedContext()['user']['name']);
        $this->assertEquals('doe', $action->getSetting()->settings['text']);
        $this->assertEquals('doe', $action->getLocalizedSetting('en')->settings['localized_text']);

        $this->callClearActionCache($action);
        $this->assertEquals('smith', $action->getExposedContext()['user']['name']);
        $this->assertEquals('default', $action->getSetting()->settings['text']);
        $this->assertEquals('default', $action->getLocalizedSetting('en')->settings['localized_text']);
    }

    public function test_get_setting_without_cache()
    {
        ManualAction::factory()
            ->action(ComplexManualAction::class)
            ->withDefaultSettings(['text' => 'default'], ['en' => ['localized_text' => 'default']])
            ->withScopedSettings(['user.name' => 'doe'], ['text' => 'doe'], ['en' => ['localized_text' => 'doe']])
            ->create();

        $action = new ComplexManualAction(User::factory()->make(['name' => 'doe']));
        $this->assertEquals('doe', $action->getSetting()->settings['text']);
        $this->assertEquals('doe', $action->getLocalizedSetting('en')->settings['localized_text']);

        $action->user = User::factory()->make(['name' => 'smith']);

        // without cache, setting is selected with the current context
        $this->assertEquals('default', $action->getSetting(useCache: false)->settings['text']);
        $this->assertEquals('default', $action->getLocalizedSetting('en', useCache: false)->settings['localized_text']);
        $this->assertEquals('default', $action->getLocalizedSettingOrFail('en', useCache: false)->settings['localized_text']);

        // cached values are not modified
        $this->assertEquals('doe', $action->getExposedContext()['user']['name']);
        $this->assertEquals('doe', $action->getSetting()->settings['text']);
        $this->assertEquals('doe', $action->getLocalizedSetting('en')->settings['localized_text']);
    }

    public function test_clear_action_cache_with_context_trait_in_parent_class()
    {
        CustomActionModelResolver::register(['settings-in-child-action' => SettingsInChildAction::class]);
        ManualAction::factory()
            ->action(SettingsInChildAction::class)
            ->withDefaultSettings(['text' => 'default'], [])
            ->withScopedSettings(['name' => 'doe'], ['text' => 'doe'], [])
            ->create();

        $action = new SettingsInChildAction('doe');
        $this->assertEquals('doe', $action->getSetting()->settings['text']);

        $action->name = 'smith';
        $this->callClearActionCache($action);
        $this->assertEquals('smith', $action->getExposedContext()['name']);
        $this->assertEquals('default', $action->getSetting()->settings['text']);
    }

    public function test_clear_action_cache_without_context_trait()
    {
        CustomActionModelResolver::register(['settings-only-manual-action' => SettingsOnlyManualAction::class]);
        ManualAction::factory()
            ->action(SettingsOnlyManualAction::class)
            ->withDefaultSettings(['text' => 'default'], ['en' => ['localized_text' => 'default']])
            ->create();

        $action = new SettingsOnlyManualAction;
        $setting = $action->getSetting();
        $localizedSetting = $action->getLocalizedSetting('en');

        $this->callClearActionCache($action);
        $this->assertNotSame($setting, $action->getSetting());
        $this->assertEquals($setting->id, $action->getSetting()->id);
        $this->assertNotSame($localizedSetting, $action->getLocalizedSetting('en'));
        $this->assertEquals($localizedSetting->id, $action->getLocalizedSetting('en')->id);

        // the context cache must not be created as a dynamic property
        $this->assertFalse(property_exists($action, 'contextCache'));
    }

    /**
     * clearActionCache is protected, it is called from the action scope.
     */
    private function callClearActionCache(object $action): void
    {
        (fn () => $this->clearActionCache())->call($action);
    }

    public function test_get_highest_priority_settings_success()
    {
        $scopedSetting = $this->getActionScopedSetting(ComplexManualAction::class, []);

        $scopedSetting->replicate()->forceFill(['priority' => null, 'name' => '1'])->save();
        $scopedSetting->replicate()->forceFill(['priority' => 0, 'name' => '2'])->save();
        $scopedSetting->replicate()->forceFill(['priority' => 2, 'name' => '3'])->save();

        $highestPriority = $scopedSetting->replicate()->forceFill(['priority' => 10, 'name' => '4']);
        $highestPriority->save();

        $action = new ComplexManualAction(User::factory()->make());
        $setting = $action->getSetting();

        $this->assertEquals($highestPriority->id, $setting->id);
    }

    public function test_get_highest_priority_settings_failure()
    {
        $scopedSetting = $this->getActionScopedSetting(ComplexManualAction::class, []);

        $scopedSetting->replicate()->forceFill(['priority' => 10, 'name' => '1'])->save();
        $scopedSetting->replicate()->forceFill(['priority' => 10, 'name' => '2'])->save();

        $action = new ComplexManualAction(User::factory()->make());

        $this->expectExceptionMessage('cannot resolve conflict between several scoped settings');
        $action->getSetting();
    }

    public function test_get_highest_priority_settings_with_zero_priority()
    {
        $scopedSetting = $this->getActionScopedSetting(ComplexManualAction::class, []);
        $scopedSetting->forceFill(['priority' => null])->save();
        $scopedSetting->replicate()->forceFill(['priority' => null, 'name' => '1'])->save();

        $highestPriority = $scopedSetting->replicate()->forceFill(['priority' => 0, 'name' => '2']);
        $highestPriority->save();

        $action = new ComplexManualAction(User::factory()->make());
        $this->assertEquals($highestPriority->id, $action->getSetting()->id);
    }

    public function test_get_setting_with_context_scoper_returning_collection()
    {
        ContextScoperFacade::swap(new class extends ContextScoper
        {
            public function getScopedSettings(Action $action, array $context): Collection|array
            {
                return collect(parent::getScopedSettings($action, $context));
            }
        });

        $scopedSetting = $this->getActionScopedSetting(ComplexManualAction::class, []);
        $action = new ComplexManualAction(User::factory()->make());
        $this->assertEquals($scopedSetting->id, $action->getSetting()->id);

        $highestPriority = $scopedSetting->replicate()->forceFill(['priority' => 10, 'name' => '1']);
        $highestPriority->save();
        $action = new ComplexManualAction(User::factory()->make());
        $this->assertEquals($highestPriority->id, $action->getSetting()->id);
    }

    public function test_force_settings_clears_localized_setting_cache()
    {
        $manualAction = ManualAction::factory()
            ->action(ComplexManualAction::class)
            ->withDefaultSettings(['text' => 'default'], ['en' => ['localized_text' => 'default']])
            ->withScopedSettings(['user.name' => 'doe'], ['text' => 'doe'], ['en' => ['localized_text' => 'doe']])
            ->create();

        $action = new ComplexManualAction(User::factory()->make(['name' => 'smith']));
        $this->assertEquals('default', $action->getLocalizedSetting('en')->settings['localized_text']);

        $action->forceSetting($manualAction->scopedSettings->first());
        $this->assertEquals('doe', $action->getLocalizedSetting('en')->settings['localized_text']);
    }

    public function test_get_localized_setting_without_cache_retrieves_setting_once()
    {
        ManualAction::factory()->action(SimpleManualAction::class)->withDefaultSettings()->create();
        $action = new SimpleManualAction;

        DB::enableQueryLog();
        $action->getLocalizedSetting('it', 'es', useCache: false);
        $actionQueries = collect(DB::getQueryLog())
            ->filter(fn ($query) => str_contains($query['query'], 'custom_manual_actions'));

        $this->assertCount(1, $actionQueries);
    }
}
