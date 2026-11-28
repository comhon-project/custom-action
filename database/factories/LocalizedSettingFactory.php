<?php

namespace Database\Factories;

use Comhon\CustomAction\Models\DefaultSetting;
use Comhon\CustomAction\Models\LocalizedSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LocalizedSetting>
 */
class LocalizedSettingFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<LocalizedSetting>
     */
    protected $model = LocalizedSetting::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        return [
            'localizable_id' => null,
            'localizable_type' => null,
            'locale' => 'en',
            'settings' => [],
        ];
    }

    /**
     * Configure the model factory.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (LocalizedSetting $actionLocalizedSettings) {
            // the model is not saved yet, the localizable may not be set
            if ($actionLocalizedSettings->getAttribute('localizable_id') === null) {
                $actionLocalizedSettings->localizable()->associate(DefaultSetting::factory()->create());
            }
        });
    }
}
