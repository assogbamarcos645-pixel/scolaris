<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BulletinHistorique extends Model
{
    use HasFactory;

    protected $table = 'bulletin_historiques';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'bulletin_id',
        'ancien_statut',
        'nouveau_statut',
        'motif',
        'modifie_par',
    ];

    /**
     * Bulletin concerné.
     *
     * @return BelongsTo<Bulletin, $this>
     */
    public function bulletin(): BelongsTo
    {
        return $this->belongsTo(Bulletin::class, 'bulletin_id');
    }

    /**
     * Utilisateur ayant effectué la modification.
     *
     * @return BelongsTo<User, $this>
     */
    public function modifiePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifie_par');
    }
}
