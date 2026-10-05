<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Model;

abstract class Controller
{
    /**
     * Move a record to a new status only if it is still in one of $from —
     * checked and written in one UPDATE, so two clicks (or two open tabs)
     * can't both apply, and a stale page can't overwrite a newer status.
     * On success the model is refreshed with $changes.
     */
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
