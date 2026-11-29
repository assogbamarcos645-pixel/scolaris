<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Note extends Model
{
    use HasFactory;

    protected $table = 'notes';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'evaluation_id',
        'eleve_id',
        'valeur',
        'absent',
        'observation',
        'saisi_par',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valeur' => 'float',
            'absent' => 'boolean',
        ];
    }

    /**
     * Évaluation à laquelle appartient cette note.
     *
     * @return BelongsTo<Evaluation, $this>
     */
    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class, 'evaluation_id');
    }

    /**
     * Élève ayant reçu cette note.
     *
     * @return BelongsTo<Eleve, $this>
     */
    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class, 'eleve_id');
    }

    /**
     * Utilisateur ayant saisi la note.
     *
     * @return BelongsTo<User, $this>
     */
    public function auteurSaisie(): BelongsTo
    {
        return $this->belongsTo(User::class, 'saisi_par');
    }

    /**
     * Historique des modifications de cette note.
     *
     * @return HasMany<NoteHistorique, $this>
     */
    public function historiques(): HasMany
    {
        return $this->hasMany(NoteHistorique::class, 'note_id')->orderByDesc('id');
    }
}
