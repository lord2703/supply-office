<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Model;

// Base controller.
abstract class Controller
{
    // Changes a status only if the record is still in one of the given statuses.
    protected function transition(Model $model, array $from, array $changes): bool
    {
        $changes['updated_at'] = now();

        $updated = $model->newQuery()
            ->whereKey($model->getKey())
            ->whereIn('status', $from)
            ->update($changes);

        if ($updated) {
            $model->refresh();
        }

        return (bool) $updated;
    }
}
