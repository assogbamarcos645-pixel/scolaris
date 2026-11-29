<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class NotificationEnvoi extends Model
{
    use AppartientAEtablissement;

    protected $table = 'notification_envois';

    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'etablissement_id',
        'notifiable_id',
        'notifiable_type',
        'type',
        'canal',
        'statut',
        'erreur',
        'reference_type',
        'reference_id',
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
            'created_at' => 'datetime',
        ];
    }

    /**
     * Entité notifiée (ex: User).
     */
    public function notifiable(): MorphTo
    {
        return $this->morphTo();
    }
}
