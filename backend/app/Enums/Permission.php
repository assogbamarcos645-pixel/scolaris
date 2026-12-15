<?php

namespace App\Enums;

enum Permission: string
{
    case ETABLISSEMENTS_GERER = 'etablissements.gerer';
    case PERSONNEL_GERER = 'personnel.gerer';
    case PARAMETRES_GERER = 'parametres.gerer';
    case ANNEES_GERER = 'annees.gerer';
    case CLASSES_GERER = 'classes.gerer';
    case ELEVES_GERER = 'eleves.gerer';
    case INSCRIPTIONS_GERER = 'inscriptions.gerer';
    case PEDAGOGIE_GERER = 'pedagogie.gerer';
    case NOTES_SAISIR = 'notes.saisir';
    case VIE_SCOLAIRE_GERER = 'vie_scolaire.gerer';
    case DISCIPLINE_GERER = 'discipline.gerer';
    case FINANCES_GERER = 'finances.gerer';
    case DOCUMENTS_GERER = 'documents.gerer';
    case DASHBOARD_DIRECTEUR = 'dashboard.directeur';
    case DASHBOARD_ENSEIGNANT = 'dashboard.enseignant';
    case DASHBOARD_PARENT = 'dashboard.parent';
    case DASHBOARD_ELEVE = 'dashboard.eleve';

    public function label(): string
    {
        return match ($this) {
            self::ETABLISSEMENTS_GERER => 'Gérer les établissements',
            self::PERSONNEL_GERER => 'Gérer l\'équipe de direction et le personnel',
            self::PARAMETRES_GERER => 'Configurer les paramètres de l\'établissement',
            self::ANNEES_GERER => 'Gérer les années scolaires et périodes',
            self::CLASSES_GERER => 'Gérer les niveaux, classes et matières',
            self::ELEVES_GERER => 'Gérer les fiches élèves et parents',
            self::INSCRIPTIONS_GERER => 'Gérer les inscriptions et réinscriptions',
            self::PEDAGOGIE_GERER => 'Superviser la pédagogie (affectations, bulletins, examens blancs)',
            self::NOTES_SAISIR => 'Saisir et consulter les évaluations et notes',
            self::VIE_SCOLAIRE_GERER => 'Gérer la vie scolaire (appel, absences, retards, justifications)',
            self::DISCIPLINE_GERER => 'Gérer la discipline et le suivi d\'assiduité',
            self::FINANCES_GERER => 'Gérer les finances (frais, paiements, impayés, relances)',
            self::DOCUMENTS_GERER => 'Émettre et révoquer les documents officiels',
            self::DASHBOARD_DIRECTEUR => 'Consulter le tableau de bord établissement',
            self::DASHBOARD_ENSEIGNANT => 'Consulter le tableau de bord enseignant',
            self::DASHBOARD_PARENT => 'Consulter le tableau de bord parent',
            self::DASHBOARD_ELEVE => 'Consulter son espace élève (notes, bulletins, absences)',
        };
    }
}
