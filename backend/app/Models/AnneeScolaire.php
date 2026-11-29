<?php

namespace App\Models;

use App\Enums\RegimePeriode;
use App\Models\Concerns\AppartientAEtablissement;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class AnneeScolaire extends Model
{
    use AppartientAEtablissement, HasFactory, SoftDeletes;

    protected $table = 'annees_scolaires';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'etablissement_id',
        'libelle',
        'date_debut',
        'date_fin',
        'regime',
        'est_courante',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_debut' => 'date:Y-m-d',
            'date_fin' => 'date:Y-m-d',
            'regime' => RegimePeriode::class,
            'est_courante' => 'boolean',
        ];
    }

    /**
     * Périodes (semestres ou trimestres) de cette année scolaire.
     *
     * @return HasMany<Periode, $this>
     */
    public function periodes(): HasMany
    {
        return $this->hasMany(Periode::class, 'annee_scolaire_id')->orderBy('numero');
    }

    /**
     * Classes créées dans cette année scolaire.
     *
     * @return HasMany<Classe, $this>
     */
    public function classes(): HasMany
    {
        return $this->hasMany(Classe::class, 'annee_scolaire_id');
    }

    /**
     * Active cette année scolaire comme année courante de son établissement
     * après avoir désactivé les autres années du même établissement.
     */
    public function activer(): self
    {
        return DB::transaction(function (): self {
            static::withoutGlobalScopes()
                ->where('etablissement_id', $this->etablissement_id)
                ->where('id', '!=', $this->id)
                ->where('est_courante', true)
                ->update(['est_courante' => false]);

            $this->est_courante = true;
            $this->save();

            return $this;
        });
    }

    /**
     * Génère automatiquement les périodes par défaut selon le régime de l'année.
     * Semestriel : S1 (coeff 1), S2 (coeff 2).
     * Trimestriel : T1 (coeff 1), T2 (coeff 1), T3 (coeff 1).
     */
    public function genererPeriodesParDefaut(): void
    {
        $regime = $this->regime instanceof RegimePeriode
            ? $this->regime
            : RegimePeriode::from((string) $this->regime);

        $debut = CarbonImmutable::parse($this->date_debut)->startOfDay();
        $fin = CarbonImmutable::parse($this->date_fin)->startOfDay();
        $totalJours = max(1, (int) $debut->diffInDays($fin));

        if ($regime === RegimePeriode::SEMESTRIEL) {
            $nbPeriodes = 2;
            $prefixe = 'Semestre';
            $coefficients = [1 => 1.0, 2 => 2.0];
        } else {
            $nbPeriodes = 3;
            $prefixe = 'Trimestre';
            $coefficients = [1 => 1.0, 2 => 1.0, 3 => 1.0];
        }

        $cursor = $debut;

        for ($i = 1; $i <= $nbPeriodes; $i++) {
            if ($i === $nbPeriodes) {
                $periodeFin = $fin;
            } else {
                $joursOffset = (int) floor(($totalJours * $i) / $nbPeriodes) - 1;
                $periodeFin = $debut->addDays(max(0, $joursOffset));
                if ($periodeFin->lt($cursor)) {
                    $periodeFin = $cursor;
                }
            }

            Periode::withoutGlobalScopes()->updateOrCreate(
                [
                    'annee_scolaire_id' => $this->id,
                    'numero' => $i,
                ],
                [
                    'etablissement_id' => $this->etablissement_id,
                    'libelle' => "{$prefixe} {$i}",
                    'date_debut' => $cursor->toDateString(),
                    'date_fin' => $periodeFin->toDateString(),
                    'coefficient' => $coefficients[$i],
                ]
            );

            $cursor = $periodeFin->addDay();
            if ($cursor->gt($fin)) {
                $cursor = $fin;
            }
        }
    }

    /**
     * Vérifie si l'année scolaire contient déjà des classes (actives ou archivées).
     */
    public function contientDesClasses(): bool
    {
        return $this->classes()->withTrashed()->exists();
    }
}
