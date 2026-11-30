<?php

namespace App\Observers;

use App\Models\Note;
use App\Services\DashboardService;
use Illuminate\Database\Eloquent\Model;

class DashboardCacheObserver
{
    public function saved(Model $model): void
    {
        $this->invalider($model);
    }

    public function deleted(Model $model): void
    {
        $this->invalider($model);
    }

    public function restored(Model $model): void
    {
        $this->invalider($model);
    }

    protected function invalider(Model $model): void
    {
        $etablissementId = $model->etablissement_id ?? null;

        if (! $etablissementId && $model instanceof Note) {
            $etablissementId = $model->evaluation?->etablissement_id
                ?? $model->eleve?->etablissement_id;
        }

        if ($etablissementId) {
            DashboardService::invaliderCache((int) $etablissementId);
        }
    }
}
