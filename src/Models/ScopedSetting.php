<?php

namespace Comhon\CustomAction\Models;

use Database\Factories\ScopedSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $name
 * @property array<string, mixed> $scope
 * @property int|null $priority
 */
class ScopedSetting extends Setting
{
    /** @use HasFactory<ScopedSettingFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'custom_action_scoped_settings';

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'scope' => 'array',
        'settings' => 'array',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'settings',
        'scope',
        'priority',
    ];
}
