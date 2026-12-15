<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreInscription extends Model
{
    use AppartientAEtablissement;

    protected $table = 'pre_inscriptions';

    protected $fillable = [
        'etablissement_id',
        'annee_scolaire_id',
        'niveau_souhaite_id',
        'reference',
        'nom_eleve',
        'prenoms_eleve',
        'sexe',
        'date_naissance',
        'lieu_naissance',
        'adresse',
        'nom_parent',
        'prenoms_parent',
        'telephone_parent',
        'email_parent',
        'piece_justificative_nom',
        'piece_justificative_data',
        'piece_justificative_mime',
        'statut',
        'motif_refus',
        'eleve_id',
        'traite_par_user_id',
        'traite_le',
    ];

    protected $hidden = [
        'piece_justificative_data',
    ];

    protected function casts(): array
    {
        return [
            'date_naissance' => 'date:Y-m-d',
            'traite_le' => 'datetime',
        ];
    }

    public function niveauSouhaite(): BelongsTo
    {
        return $this->belongsTo(Niveau::class, 'niveau_souhaite_id');
    }

    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class, 'eleve_id');
    }
}
