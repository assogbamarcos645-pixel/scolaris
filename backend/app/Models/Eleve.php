<?php

namespace App\Models;

use App\Enums\Sexe;
use App\Enums\StatutInscription;
use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Eleve extends Model
{
    use AppartientAEtablissement, HasFactory, SoftDeletes;

    protected $table = 'eleves';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'etablissement_id',
        'user_id',
        'matricule',
        'nom',
        'prenoms',
        'sexe',
        'date_naissance',
        'lieu_naissance',
        'adresse',
        'photo_path',
        'photo_data',
        'photo_mime',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'photo_data',
        'photo_mime',
    ];

    /**
     * Retourne la photo de l'élève sous forme de Data URI persistante (compatible Render gratuit & DomPDF).
     */
    public function photoDataUri(): ?string
    {
        if (! empty($this->photo_data) && ! empty($this->photo_mime)) {
            return "data:{$this->photo_mime};base64,{$this->photo_data}";
        }

        return null;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sexe' => Sexe::class,
            'date_naissance' => 'date:Y-m-d',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Parents ou tuteurs liés à cet élève.
     *
     * @return BelongsToMany<ParentEleve, $this>
     */
    public function parents(): BelongsToMany
    {
        return $this->belongsToMany(ParentEleve::class, 'eleve_parent', 'eleve_id', 'parent_id')
            ->withPivot(['lien', 'est_contact_principal'])
            ->withTimestamps();
    }

    /**
     * Toutes les inscriptions de l'élève au fil des années scolaires.
     *
     * @return HasMany<Inscription, $this>
     */
    public function inscriptions(): HasMany
    {
        return $this->hasMany(Inscription::class, 'eleve_id');
    }

    /**
     * Inscription active de l'élève pour l'année scolaire courante de son établissement.
     *
     * @return HasOne<Inscription, $this>
     */
    public function inscriptionCourante(): HasOne
    {
        return $this->hasOne(Inscription::class, 'eleve_id')
            ->where('statut', StatutInscription::ACTIVE->value)
            ->whereHas('anneeScolaire', function ($query): void {
                $query->withoutGlobalScopes()->where('est_courante', true);
            });
    }

    /**
     * Notes reçues par l'élève.
     *
     * @return HasMany<Note, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class, 'eleve_id');
    }

    /**
     * Remises accordées à cet élève.
     *
     * @return HasMany<Remise, $this>
     */
    public function remises(): HasMany
    {
        return $this->hasMany(Remise::class, 'eleve_id');
    }

    /**
     * Paiements effectués pour cet élève.
     *
     * @return HasMany<Paiement, $this>
     */
    public function paiements(): HasMany
    {
        return $this->hasMany(Paiement::class, 'eleve_id');
    }

    /**
     * Faits actuels, observations, incidents et félicitations enregistrés sur l'élève.
     *
     * @return HasMany<FaitEleve, $this>
     */
    public function faits(): HasMany
    {
        return $this->hasMany(FaitEleve::class, 'eleve_id');
    }

    /**
     * Documents administratifs émis pour cet élève.
     *
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'eleve_id');
    }
}
