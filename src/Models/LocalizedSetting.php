<?php

namespace Comhon\CustomAction\Models;

use Database\Factories\LocalizedSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $localizable_type
 * @property int $localizable_id
 * @property string $locale
 * @property array<string, mixed> $settings
 * @property-read Setting $localizable
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class LocalizedSetting extends Model
{
    /** @use HasFactory<LocalizedSettingFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'custom_action_localized_settings';

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'settings' => 'array',
    ];

    /**
     * @return MorphTo<Model, $this>
     */
    public function localizable(): MorphTo
    {
        return $this->morphTo();
    }
}
