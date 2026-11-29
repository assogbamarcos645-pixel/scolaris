<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ParentEleve extends Model
{
    use AppartientAEtablissement, HasFactory, SoftDeletes;

    protected $table = 'parents';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'etablissement_id',
        'user_id',
        'nom',
        'prenoms',
        'telephone',
        'email',
        'profession',
        'adresse',
    ];

    /**
     * Compte utilisateur (rôle parent) associé à cette fiche parent.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Élèves rattachés à ce parent ou tuteur.
     *
     * @return BelongsToMany<Eleve, $this>
     */
    public function eleves(): BelongsToMany
    {
        return $this->belongsToMany(Eleve::class, 'eleve_parent', 'parent_id', 'eleve_id')
            ->withPivot(['lien', 'est_contact_principal'])
            ->withTimestamps();
    }
}
