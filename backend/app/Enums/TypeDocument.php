<?php

namespace App\Enums;

enum TypeDocument: string
{
    case CERTIFICAT_SCOLARITE = 'certificat_scolarite';
    case ATTESTATION_INSCRIPTION = 'attestation_inscription';
    case CARTE_SCOLAIRE = 'carte_scolaire';

    /**
     * Préfixe utilisé pour la numérotation officielle séquentielle du document.
     */
    public function prefixe(): string
    {
        return match ($this) {
            self::CERTIFICAT_SCOLARITE => 'CS',
            self::ATTESTATION_INSCRIPTION => 'AI',
            self::CARTE_SCOLAIRE => 'CT',
        };
    }

    /**
     * Libellé lisible en français.
     */
    public function libelle(): string
    {
        return match ($this) {
            self::CERTIFICAT_SCOLARITE => 'Certificat de Scolarité',
            self::ATTESTATION_INSCRIPTION => "Attestation d'Inscription",
            self::CARTE_SCOLAIRE => 'Carte Scolaire',
        };
    }
}
