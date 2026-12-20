/**
 * Dictionnaire complet Français -> Yorùbá (YO) + moteur de règles de repli instantané (0 ms)
 * pour la vitrine publique et l'ensemble des tableaux de bord Scolaris.
 */

const RAW_FR_YO: Record<string, string> = {
  // Navigation & Footer
  'Accueil': 'Ilé',
  'Le logiciel': 'Ètò kọ̀mpútà',
  'Fonctionnalités': 'Àwọn ẹ̀yà ara',
  'Services': 'Àwọn iṣẹ́',
  'Tarifs': 'Àwọn iye owó',
  'Tarifs & Devis': 'Iye owó àti ìṣirò',
  'À propos': 'Nípa wa',
  'Contact': 'Kàn sí wa',
  'Nous joindre': 'Kàn sí wa',
  'FAQ': 'Àwọn ìbéèrè',
  'Questions fréquentes': 'Àwọn ìbéèrè tó wọ́pọ̀',
  'Se connecter': 'Wọlé',
  'Se connecter à mon espace': 'Wọlé sí àyè mi',
  'Connexion': 'Ìwọlé',
  'Déconnexion': 'Jáde',
  'Demander une démo': 'Béèrè àfihàn',
  'Demander une démonstration': 'Béèrè àfihàn',
  'Découvrir le logiciel': 'Ṣàwárí ètò náà',
  'Demander un devis': 'Béèrè ìṣirò owó',
  'Administration & direction': 'Ìṣàkóso àti olórí ilé-ìwé',
  'Espace enseignants': 'Àyè àwọn olùkọ́',
  'Espace parents & élèves': 'Àyè àwọn òbí àti akẹ́kọ̀ọ́',
  'Notes, bulletins & éditions': 'Àwọn àmì, ìwé ìròyìn àti títẹ̀',
  'Emplois du temps': 'Àtòjọ àkókò ẹ̀kọ́',
  'Paiements scolaires FCFA': 'Ìsanwó ilé-ìwé FCFA',
  'Pré-inscription en ligne': 'Ìforúkọsílẹ̀ ṣáájú lórí ayélujára',
  'Bénin': 'Orílẹ̀-èdè Bẹ̀nẹ̀',
  'Cotonou · 12 départements': 'Kọ́tọ́nú · Ẹ̀ka 12',
  'E-mail': 'Ímeèlì',
  'Mentions légales': 'Àkọsílẹ̀ òfin',
  'Confidentialité': 'Ààbò ìkọ̀kọ̀',
  "Le logiciel de gestion scolaire pensé pour les écoles primaires, collèges et lycées du Bénin.":
    'Ètò ìṣàkóso ilé-ìwé tí a ṣe fún àwọn ilé-ìwé alákọ̀ọ́bẹ̀rẹ̀ àti girama ní Bẹ̀nẹ̀.',
  "© 2026 Scolaris Bénin — Conforme à l'arrêté MESTFP 2024. Tous droits réservés.":
    '© 2026 Scolaris Bẹ̀nẹ̀ — Ní ìbámu pẹ̀lú òfin MESTFP 2024. Gbogbo ẹ̀tọ́ wà ní ìpamọ́.',

  // Hero & Accueil
  'Conçu spécialement pour le Bénin': 'A ṣe é pàtàkì fún Bẹ̀nẹ̀',
  'Toute la vie de votre établissement,': 'Gbogbo ìgbésí ayé ilé-ìwé rẹ,',
  'dans une seule plateforme.': 'nínú pẹpẹ kan ṣoṣo.',
  'Inscriptions, notes, bulletins officiels MESTFP, emplois du temps, paiements FCFA & Mobile Money, examens blancs : Scolaris simplifie le travail de la direction, donne aux enseignants un espace sur leur téléphone et ouvre aux parents et élèves le suivi en direct.':
    'Ìforúkọsílẹ̀, àmì ẹ̀kọ́, ìwé ìròyìn MESTFP, àtòjọ àkókò, ìsanwó FCFA àti Mobile Money, ìdánwò àdánwò : Scolaris ń mú iṣẹ́ ìṣàkóso rọrùn, ó fún àwọn olùkọ́ ní àyè lórí fóònù wọn, ó sì jẹ́ kí àwọn òbí àti akẹ́kọ̀ọ́ tẹ̀lé àbájáde ní tààrà.',
  'Ordinateur, tablette et téléphone': 'Kọ̀mpútà, táblẹ́ẹ̀tì àti fóònù',
  'Trimestres ou semestres': 'Ìdá mẹ́ta tàbí ìdá méjì ọdún',
  'Accès protégés par profil': 'Ìwọlé tí a dáàbò bò nípa ipò',
  'Droits par profil': 'Ẹ̀tọ́ nípa ipò',
  'Exports Excel & PDF': 'Ìgbéjáde Excel àti PDF',
  'Notes & moyennes': 'Àmì àti àpapọ̀',
  'Mobile Money FCFA': 'Mobile Money FCFA',
  'Pré-inscriptions en ligne': 'Ìforúkọsílẹ̀ ṣáájú lórí ayélujára',
  '14 Séries MESTFP 2024': 'Ẹ̀ka 14 MESTFP 2024',
  'ScolaBot IA': 'Olùrànlọ́wọ́ ScolaBot IA',
  "Qu'est-ce que Scolaris ?": 'Kí ni Scolaris?',
  'Le logiciel qui gère': 'Ètò tí ó ń ṣàkóso',
  'toute la vie scolaire.': 'gbogbo ìgbésí ayé ilé-ìwé.',
  'espaces : administration, enseignants, parents et élèves':
    'àyè mẹ́rin : ìṣàkóso, olùkọ́, òbí àti akẹ́kọ̀ọ́',
  'modules reliés entre eux, sans double saisie':
    'àwọn ẹ̀ka tí ó so pọ̀ láìsí àtúnkọ',
  'éditions imprimables : bulletins, relevés, cartes, bilans…':
    'àwọn ìwé títẹ̀ : ìwé ìròyìn, káàdì ilé-ìwé, àkópọ̀…',
  'départements couverts partout au Bénin':
    'ẹ̀ka ìjọba tí a bo káàkiri Bẹ̀nẹ̀',

  // Espaces & Navigation App
  'Tableau de bord': 'Pátákó àkóso',
  "Vue d'ensemble": 'Àkópọ̀',
  'Mon espace': 'Àyè mi',
  'Mon espace élève': 'Àyè akẹ́kọ̀ọ́ mi',
  'Élèves': 'Àwọn akẹ́kọ̀ọ́',
  'Parents': 'Àwọn òbí',
  'Enseignants': 'Àwọn olùkọ́',
  'Profs': 'Àwọn olùkọ́',
  'Classes': 'Àwọn kíláàsì',
  'Classes & Affectations': 'Àwọn kíláàsì àti iṣẹ́',
  'Inscriptions': 'Ìforúkọsílẹ̀',
  'Pré-inscriptions': 'Ìforúkọsílẹ̀ ṣáájú',
  'Notes': 'Àwọn àmì',
  'Mes Notes': 'Àwọn àmì mi',
  'Saisie des Notes': 'Ìkọsílẹ̀ àwọn àmì',
  'Saisir les notes': 'Kọ àwọn àmì',
  'Évaluations': 'Àwọn ìdánwò',
  'Bulletins': 'Ìwé ìròyìn àbájáde',
  'Mes Bulletins': 'Ìwé ìròyìn mi',
  'Conseil de Classe': 'Ìgbìmọ̀ kíláàsì',
  'Suivi, Décrochage & Orientation': 'Ìtẹ̀lé, ìkìlọ̀ àti ìtọ́sọ́nà',
  'Emploi du temps': 'Àtòjọ àkókò ẹ̀kọ́',
  'Emploi du temps & Devoirs': 'Àtòjọ àkókò àti iṣẹ́ ilé',
  'Emploi du temps & Cahier de texte': 'Àtòjọ àkókò àti ìwé ẹ̀kọ́',
  'Cahier de texte & Devoirs': 'Ìwé ẹ̀kọ́ àti iṣẹ́ ilé',
  'Cours & Devoirs PDF': 'Ẹ̀kọ́ àti iṣẹ́ PDF',
  'QCM en ligne': 'Ìdánwò lórí ayélujára',
  'Absences': 'Àìsí ní ilé-ìwé',
  'Mes Absences': 'Àìsí mi',
  'Absences & Retards': 'Àìsí àti ìpẹ́',
  'Vie scolaire & Discipline': 'Ìgbésí ayé ilé-ìwé àti ìbáwí',
  'QR Code, Agenda, RDV & Matériel': 'Kóòdù QR, kàlẹ́ńdà, ìpàdé àti ohun èlò',
  'Santé & Infirmerie': 'Ìlera àti ilé ìtọ́jú',
  'Bibliothèque, Cantine & Bus': 'Ilé-ìwé, oúnjẹ àti ọkọ̀',
  'Finances & Frais': 'Ìṣúná àti owó ilé-ìwé',
  'Dépenses & Budget': 'Ìnáwó àti ètò ìṣúná',
  'RH & Vacations': 'Àwọn òṣìṣẹ́ àti owó oṣù',
  'Paiements': 'Ìsanwó',
  'Notifications': 'Àwọn ìfitónilétí',
  'Circulaires': 'Àwọn ìkéde',
  'Circulaires & Messagerie': 'Ìkéde àti ìfọ̀rọ̀wánilẹ́nuwò',
  'Messagerie directe': 'Ìfọ̀rọ̀wánilẹ́nuwò tààrà',
  "Journal d'audit": 'Ìwé àkọsílẹ̀ àyẹ̀wò',
  'Examens & Inspection': 'Ìdánwò àti àyẹ̀wò',
  'Examens Blancs': 'Ìdánwò àdánwò',
  'Paramètres & Sauvegardes': 'Ètò àti ìpamọ́',
  'Mon abonnement SaaS': 'Ìforúkọsílẹ̀ SaaS mi',
  'Abonnements SaaS': 'Àwọn ìforúkọsílẹ̀ SaaS',
  'Établissements': 'Àwọn ilé-ìwé',
  'Directeurs & Équipes': 'Àwọn olórí àti ẹgbẹ́',
  'Équipe & Rôles': 'Ẹgbẹ́ àti ojúṣe',
  'Sécurité & 2FA': 'Ààbò àti 2FA',
  'Mon Profil': 'Profaili mi',
  'Mes Enfants': 'Àwọn ọmọ mi',
  'Mes Classes': 'Àwọn kíláàsì mi',
  'Appel de Classe': 'Ìpè orúkọ kíláàsì',
  'Calendrier & RDV': 'Kàlẹ́ńdà àti ìpàdé',

  // Actions, jours & UI commune
  'Enregistrer': 'Fipamọ́',
  'Enregistrer les modifications': 'Fipamọ́ àwọn àyípadà',
  'Annuler': 'Fagilé',
  'Supprimer': 'Parẹ́',
  'Modifier': 'Ṣàtúnṣe',
  'Ajouter': 'Fi kún',
  'Rechercher': 'Wá',
  'Actualiser': 'Sọ di tuntun',
  'Télécharger': 'Gba sílẹ̀',
  'Imprimer': 'Tẹ̀ jáde',
  'Imprimer le tableau': 'Tẹ tábìlì jáde',
  'Envoyer': 'Firánṣẹ́',
  'Fermer': 'Tì',
  'Valider': 'Jẹ́rìísí',
  'Confirmer': 'Jẹ́rìísí',
  'Bonjour': 'Ẹ káàárọ̀',
  'Toutes les classes': 'Gbogbo kíláàsì',
  'Tableau général': 'Tábìlì gbogbogbò',
  'Par jour': 'Lọ́jọ́ọjọ́',
  'Lundi': 'Ọjọ́ Ajé',
  'Mardi': 'Ọjọ́ Ìṣẹ́gun',
  'Mercredi': 'Ọjọ́rú',
  'Jeudi': 'Ọjọ́bọ̀',
  'Vendredi': 'Ọjọ́ Ẹtì',
  'Samedi': 'Ọjọ́ Àbámẹ́ta',
  'Mathématiques': 'Ìṣirò (Mathématiques)',
  'Français': 'Èdè Faransé',
  'Anglais': 'Èdè Gẹ̀ẹ́sì',
  'Soldé': 'Ti san tán',
  'Verrouillé': 'Ti tì pa',
  'En édition': 'Ní ṣíṣàtúnṣe',
  'Accès rapide…': 'Ìwọlé kíákíá…',
  'Essayer Scolaris en 1 clic (Mode démo)': 'Gbìyànjú Scolaris ní títẹ̀ kan (Àfihàn)',
  'Directeur': 'Olórí ilé-ìwé',
  'Enseignant': 'Olùkọ́',
  'Parent': 'Òbí',
  'Élève': 'Akẹ́kọ̀ọ́',
};

const normalizeKey = (text: string): string =>
  text
    .replace(/[\u2018\u2019]/g, "'")
    .replace(/\u00A0/g, ' ')
    .replace(/\s+/g, ' ')
    .trim();

export const DICT_FR_YO: Record<string, string> = Object.fromEntries(
  Object.entries(RAW_FR_YO).map(([k, v]) => [normalizeKey(k), v])
);

export const DICT_FR_YO_LOWER: Record<string, string> = Object.fromEntries(
  Object.entries(DICT_FR_YO).map(([k, v]) => [k.toLowerCase(), v])
);

// Règles lexicales de repli instantané FR -> YO (pour les phrases dynamiques ou hors dictionnaire)
const YO_REPLACEMENTS: Array<[RegExp, string]> = [
  [/\bEmploi du temps\b/gi, 'Àtòjọ àkókò ẹ̀kọ́'],
  [/\bCahier de texte\b/gi, 'Ìwé ẹ̀kọ́'],
  [/\bTableau de bord\b/gi, 'Pátákó àkóso'],
  [/\bAnnée scolaire\b/gi, 'Ọdún ilé-ìwé'],
  [/\bConseil de classe\b/gi, 'Ìgbìmọ̀ kíláàsì'],
  [/\bTaux de réussite\b/gi, 'Ìwọ̀n àṣeyọrí'],
  [/\bTaux de recouvrement\b/gi, 'Ìwọ̀n ìsanwó'],
  [/\bMoyenne générale\b/gi, 'Àpapọ̀ àmì'],
  [/\bÉtablissement(s)?\b/gi, 'Ilé-ìwé'],
  [/\bÉlèves?\b/gi, 'Akẹ́kọ̀ọ́'],
  [/\bParents?\b/gi, 'Òbí'],
  [/\bEnseignants?\b/gi, 'Olùkọ́'],
  [/\bDirecteur\b/gi, 'Olórí ilé-ìwé'],
  [/\bClasses?\b/gi, 'Kíláàsì'],
  [/\bMatières?\b/gi, 'Ẹ̀kọ́'],
  [/\bBulletins?\b/gi, 'Ìwé ìròyìn'],
  [/\bNotes?\b/gi, 'Àmì'],
  [/\bAbsences?\b/gi, 'Àìsí'],
  [/\bRetards?\b/gi, 'Ìpẹ́'],
  [/\bPaiements?\b/gi, 'Ìsanwó'],
  [/\bFactures?\b/gi, 'Ìwé owó'],
  [/\bDevoirs?\b/gi, 'Iṣẹ́ ilé'],
  [/\bExamens?\b/gi, 'Ìdánwò'],
  [/\bSéances?\b/gi, 'Ìpàdé ẹ̀kọ́'],
  [/\bSanctions?\b/gi, 'Ìbáwí'],
  [/\bNotifications?\b/gi, 'Ìfitónilétí'],
  [/\bMessages?\b/gi, 'Ìfọ̀rọ̀wánilẹ́nuwò'],
  [/\bCirculaires?\b/gi, 'Ìkéde'],
  [/\bStatistiques?\b/gi, 'Ìṣirò'],
  [/\bParamètres?\b/gi, 'Ètò'],
  [/\bSécurité\b/gi, 'Ààbò'],
  [/\bTélécharger\b/gi, 'Gba sílẹ̀'],
  [/\bEnregistrer\b/gi, 'Fipamọ́'],
  [/\bSupprimer\b/gi, 'Parẹ́'],
  [/\bAjouter\b/gi, 'Fi kún'],
  [/\bModifier\b/gi, 'Ṣàtúnṣe'],
  [/\bAnnuler\b/gi, 'Fagilé'],
  [/\bImprimer\b/gi, 'Tẹ̀ jáde'],
  [/\bRechercher\b/gi, 'Wá'],
  [/\bConnexion\b/gi, 'Ìwọlé'],
  [/\bDéconnexion\b/gi, 'Jáde'],
  [/\bBonjour\b/gi, 'Ẹ káàárọ̀'],
  [/\bBienvenue\b/gi, 'Ẹ kú àbọ̀'],
  [/\bGratuit\b/gi, 'Ọ̀fẹ́'],
  [/\bBénin\b/gi, 'Bẹ̀nẹ̀'],
];

export const translateWithYoRules = (text: string): string => {
  let out = text;
  for (const [pattern, replacement] of YO_REPLACEMENTS) {
    out = out.replace(pattern, replacement);
  }
  return out;
};
