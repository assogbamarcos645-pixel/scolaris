<?php

namespace App\Models\Concerns;

use App\Enums\Role;
use App\Models\Etablissement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

trait AppartientAEtablissement
{
    /**
     * Boot le trait AppartientAEtablissement pour filtrer et affecter etablissement_id.
     */
    public static function bootAppartientAEtablissement(): void
    {
        static::addGlobalScope('etablissement', function (Builder $builder): void {
            if (! Auth::hasUser()) {
                return;
            }

            $user = Auth::user();

            if ($user && ! $user->hasRole(Role::ADMIN)) {
                $builder->where(
                    $builder->getModel()->qualifyColumn('etablissement_id'),
                    $user->etablissement_id
                );
            }
        });

        static::creating(function (Model $model): void {
            if (! Auth::hasUser()) {
                return;
            }

            $user = Auth::user();

            if ($user && ! $user->hasRole(Role::ADMIN) && empty($model->etablissement_id)) {
                $model->etablissement_id = $user->etablissement_id;
            }
        });
    }

    /**
     * Relation vers l'établissement propriétaire.
     */
    public function etablissement(): BelongsTo
    {
        return $this->belongsTo(Etablissement::class);
    }
}
