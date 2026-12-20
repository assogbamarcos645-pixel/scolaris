<?php

namespace App\Services;

use App\Models\JournalAudit;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AuditService
{
    /**
     * Enregistre une action sensible dans le journal d'audit global.
     * Ne lève jamais d'exception bloquante pour ne pas perturber le flux métier.
     *
     * @param  array<string, mixed>|null  $details
     */
    public static function enregistrer(
        string $action,
        string $entiteType,
        ?int $entiteId,
        string $resume,
        ?array $details = null,
        ?User $user = null,
        ?int $etablissementId = null
    ): void {
        try {
            if (! Schema::hasTable('journaux_audit')) {
                return;
            }

            $actor = $user ?? request()?->user();
            $roleValue = $actor?->role instanceof \BackedEnum
                ? $actor->role->value
                : (is_string($actor?->role) ? $actor->role : null);

            JournalAudit::create([
                'etablissement_id' => $etablissementId ?? ($actor?->etablissement_id ? (int) $actor->etablissement_id : null),
                'user_id' => $actor?->id,
                'user_nom' => $actor?->name ?? 'Système',
                'user_role' => $roleValue,
                'action' => $action,
                'entite_type' => $entiteType,
                'entite_id' => $entiteId,
                'resume' => mb_substr($resume, 0, 255),
                'details' => $details,
                'ip_address' => request()?->ip(),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('AuditService::enregistrer échoué', ['error' => $e->getMessage()]);
        }
    }
}
