<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JournalAudit extends Model
{
    protected $table = 'journaux_audit';

    public $timestamps = false;

    protected $fillable = [
        'etablissement_id',
        'user_id',
        'user_nom',
        'user_role',
        'action',
        'entite_type',
        'entite_id',
        'resume',
        'details',
        'ip_address',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
