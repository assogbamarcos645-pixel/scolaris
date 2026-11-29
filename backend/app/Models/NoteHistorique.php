<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NoteHistorique extends Model
{
    use HasFactory;

    protected $table = 'note_historiques';

    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'note_id',
        'ancienne_valeur',
        'nouvelle_valeur',
        'ancien_absent',
        'nouvel_absent',
        'modifie_par',
        'motif',
        'created_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ancienne_valeur' => 'float',
            'nouvelle_valeur' => 'float',
            'ancien_absent' => 'boolean',
            'nouvel_absent' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Note concernée par cette entrée d'historique.
     *
     * @return BelongsTo<Note, $this>
     */
    public function note(): BelongsTo
    {
        return $this->belongsTo(Note::class, 'note_id');
    }

    /**
     * Utilisateur auteur de la modification.
     *
     * @return BelongsTo<User, $this>
     */
    public function auteurModification(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifie_par');
    }
}
