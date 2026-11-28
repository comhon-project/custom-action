<?php

namespace Comhon\CustomAction\Models;

use Database\Factories\ManualActionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class ManualAction extends Action
{
    /** @use HasFactory<ManualActionFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'custom_manual_actions';

    public function getContextClass(): string
    {
        return $this->getActionClass();
    }
}
