<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Model;

abstract class Controller
{
    /**
     * Change a record's status only if it is still in one of $from. The
     * check and the update run as one query, so a double click or an outdated
     * page can't apply the change twice. Refreshes the model on success.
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
