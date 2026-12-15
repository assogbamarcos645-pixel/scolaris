<?php

namespace App\Enums;

enum Role: string
{
    case ADMIN = 'admin';
    case DIRECTEUR = 'directeur';
    case DIRECTEUR_ADJOINT = 'directeur_adjoint';
    case CENSEUR = 'censeur';
    case CENSEUR_ADJOINT = 'censeur_adjoint';
    case SURVEILLANT = 'surveillant';
    case SURVEILLANT_ADJOINT = 'surveillant_adjoint';
    case PREFET_DISCIPLINE = 'prefet_discipline';
    case ENSEIGNANT = 'enseignant';
    case PARENT = 'parent';
    case ELEVE = 'eleve';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Administrateur plateforme',
            self::DIRECTEUR => 'Directeur',
            self::DIRECTEUR_ADJOINT => 'Directeur adjoint',
            self::CENSEUR => 'Censeur',
            self::CENSEUR_ADJOINT => 'Censeur adjoint',
            self::SURVEILLANT => 'Surveillant général',
            self::SURVEILLANT_ADJOINT => 'Surveillant adjoint',
            self::PREFET_DISCIPLINE => 'Préfet de discipline',
            self::ENSEIGNANT => 'Enseignant',
            self::PARENT => 'Parent / Tuteur',
            self::ELEVE => 'Élève',
        };
    }

    /**
     * Rôles d'encadrement d'un établissement (accédant à l'espace /directeur selon leurs permissions).
     *
     * @return list<self>
     */
    public static function rolesEncadrement(): array
    {
        return [
            self::DIRECTEUR,
            self::DIRECTEUR_ADJOINT,
            self::CENSEUR,
            self::CENSEUR_ADJOINT,
            self::SURVEILLANT,
            self::SURVEILLANT_ADJOINT,
            self::PREFET_DISCIPLINE,
        ];
    }
}
