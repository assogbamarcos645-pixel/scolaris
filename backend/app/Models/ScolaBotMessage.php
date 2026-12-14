<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScolaBotMessage extends Model
{
    protected $table = 'scolabot_messages';

    protected $fillable = [
        'conversation_id',
        'auteur',
        'contenu',
        'intention',
        'donnees',
    ];

    protected function casts(): array
    {
        return [
            'donnees' => 'array',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ScolaBotConversation::class, 'conversation_id');
    }
}
