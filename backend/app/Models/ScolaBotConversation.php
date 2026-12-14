<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScolaBotConversation extends Model
{
    protected $table = 'scolabot_conversations';

    protected $fillable = [
        'user_id',
        'etablissement_id',
        'titre',
        'dernier_message_le',
    ];

    protected function casts(): array
    {
        return [
            'dernier_message_le' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ScolaBotMessage::class, 'conversation_id')->orderBy('id');
    }
}
