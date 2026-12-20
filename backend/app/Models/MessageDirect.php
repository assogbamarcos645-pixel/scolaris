<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MessageDirect extends Model
{
    use SoftDeletes;

    protected $table = 'messages_directs';

    protected $fillable = [
        'etablissement_id',
        'expediteur_id',
        'destinataire_id',
        'eleve_id',
        'objet',
        'contenu',
        'lu_le',
    ];

    protected function casts(): array
    {
        return [
            'lu_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function expediteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'expediteur_id');
    }

    /** @return BelongsTo<User, $this> */
    public function destinataire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'destinataire_id');
    }

    /** @return BelongsTo<Eleve, $this> */
    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class, 'eleve_id');
    }
}
