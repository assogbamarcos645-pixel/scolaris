<?php

namespace App\Models;

use App\Enums\TypeEtablissement;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Etablissement extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nom',
        'type',
        'code',
        'adresse',
        'telephone',
        'email',
        'logo_data',
        'logo_mime',
        'cachet_data',
        'cachet_mime',
        'signature_data',
        'signature_mime',
        'signataire_nom',
        'actif',
        'conduite_incluse',
        'seuil_passage',
        'seuil_absences_notification',
        'delai_relances_jours',
        'canaux_notification_actifs',
    ];

    /**
     * Champs masqués de la sérialisation JSON (exposés via `logo_url`).
     *
     * @var list<string>
     */
    protected $hidden = [
        'logo_data',
        'logo_mime',
        'cachet_data',
        'cachet_mime',
        'signature_data',
        'signature_mime',
    ];

    /**
     * Attributs calculés inclus automatiquement dans les réponses JSON.
     *
     * @var list<string>
     */
    protected $appends = [
        'logo_url',
        'cachet_url',
        'signature_url',
    ];

    /**
     * Retourne le logo/insigne de l'établissement sous forme de Data URI (compatible web et DomPDF).
     */
    public function getLogoUrlAttribute(): ?string
    {
        if (empty($this->logo_data) || empty($this->logo_mime)) {
            return null;
        }

        return "data:{$this->logo_mime};base64,{$this->logo_data}";
    }

    public function getCachetUrlAttribute(): ?string
    {
        if (empty($this->cachet_data) || empty($this->cachet_mime)) {
            return null;
        }

        return "data:{$this->cachet_mime};base64,{$this->cachet_data}";
    }

    public function getSignatureUrlAttribute(): ?string
    {
        if (empty($this->signature_data) || empty($this->signature_mime)) {
            return null;
        }

        return "data:{$this->signature_mime};base64,{$this->signature_data}";
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TypeEtablissement::class,
            'actif' => 'boolean',
            'conduite_incluse' => 'boolean',
            'seuil_passage' => 'float',
            'seuil_absences_notification' => 'integer',
            'delai_relances_jours' => 'integer',
            'canaux_notification_actifs' => 'array',
        ];
    }

    /**
     * Utilisateurs rattachés à cet établissement.
     *
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Années scolaires rattachées à cet établissement.
     *
     * @return HasMany<AnneeScolaire, $this>
     */
    public function anneesScolaires(): HasMany
    {
        return $this->hasMany(AnneeScolaire::class, 'etablissement_id');
    }

    /**
     * Niveaux rattachés à cet établissement.
     *
     * @return HasMany<Niveau, $this>
     */
    public function niveaux(): HasMany
    {
        return $this->hasMany(Niveau::class, 'etablissement_id');
    }

    /**
     * Classes rattachées à cet établissement.
     *
     * @return HasMany<Classe, $this>
     */
    public function classes(): HasMany
    {
        return $this->hasMany(Classe::class, 'etablissement_id');
    }

    /**
     * Matières rattachées à cet établissement.
     *
     * @return HasMany<Matiere, $this>
     */
    public function matieres(): HasMany
    {
        return $this->hasMany(Matiere::class, 'etablissement_id');
    }

    /**
     * Élèves rattachés à cet établissement.
     *
     * @return HasMany<Eleve, $this>
     */
    public function eleves(): HasMany
    {
        return $this->hasMany(Eleve::class, 'etablissement_id');
    }

    /**
     * Parents rattachés à cet établissement.
     *
     * @return HasMany<ParentEleve, $this>
     */
    public function parents(): HasMany
    {
        return $this->hasMany(ParentEleve::class, 'etablissement_id');
    }

    /**
     * Enseignants rattachés à cet établissement.
     *
     * @return HasMany<Enseignant, $this>
     */
    public function enseignants(): HasMany
    {
        return $this->hasMany(Enseignant::class, 'etablissement_id');
    }

    /**
     * Affectations rattachées à cet établissement.
     *
     * @return HasMany<Affectation, $this>
     */
    public function affectations(): HasMany
    {
        return $this->hasMany(Affectation::class, 'etablissement_id');
    }

    /**
     * Inscriptions rattachées à cet établissement.
     *
     * @return HasMany<Inscription, $this>
     */
    public function inscriptions(): HasMany
    {
        return $this->hasMany(Inscription::class, 'etablissement_id');
    }

    /**
     * Évaluations rattachées à cet établissement.
     *
     * @return HasMany<Evaluation, $this>
     */
    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'etablissement_id');
    }
}
