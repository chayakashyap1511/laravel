<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;

trait AccessTrait
{
    protected function canAccess(Model $model): bool
    {
        return !($model->user_id !== auth()->id());
    }
}
