import { HOMEPAGE_FR_EN, HOMEPAGE_FR_FON } from './homepageDict';

/**
 * Normalise une chaîne pour la correspondance dictionnaire (espaces JSX + apostrophes).
 */
export const normalizeI18nKey = (text: string): string =>
  text
    .replace(/[\u2018\u2019]/g, "'")
    .replace(/\u00A0/g, ' ')
    .replace(/\s+/g, ' ')
    .trim();

const RAW_FR_EN: Record<string, string> = {
  // Navigation & actions globales
  'Accueil': 'Home',
  'Fonctionnalités': 'Features',
  'Tarifs': 'Pricing',
  'Tarifs & Devis': 'Pricing & Quotes',
  'À propos': 'About',
  'À propos de Scolaris': 'About Scolaris',
  'FAQ': 'FAQ',
  'Contact': 'Contact',
  'Se connecter': 'Sign in',
  'Se connecter à mon espace': 'Sign in to my portal',
  'Connexion': 'Sign in',
  'Connexion établissement': 'School sign in',
  'Déconnexion': 'Sign out',
  'Mon espace': 'My portal',
  'Demander une démo': 'Request a demo',
  'Demander une démonstration': 'Request a demo',
  'Planifier une démonstration': 'Schedule a demo',
  'Demander un devis': 'Request a quote',
  'Parler à un conseiller': 'Talk to an advisor',
  'Contacter notre équipe': 'Contact our team',
  'Voir les formules': 'View plans',
  'Voir les 11 modules complets': 'Explore all 11 modules',
  'Explorer les fonctionnalités': 'Explore features',
  'Envoyer': 'Send',
  'Envoyer la demande': 'Send request',
  'Envoyer un message': 'Send a message',
  'Envoyer une autre demande': 'Send another request',
  'Annuler': 'Cancel',
  'Enregistrer': 'Save',
  'Enregistrer les modifications': 'Save changes',
  'Modifier': 'Edit',
  'Supprimer': 'Delete',
  'Actualiser': 'Refresh',
  'Fermer': 'Close',
  'Nouveau': 'New',
  'Rechercher': 'Search',
  "Retour à l'accueil": 'Back to home',
  "Retourner à l'accueil": 'Return home',

  // Footer
  'Produit': 'Product',
  'Entreprise': 'Company',
  'La gestion scolaire, simplement.': 'School management, simplified.',
  "La gestion scolaire, simplement. Conçue pour les collèges et lycées d'enseignement général et technique au Bénin.":
    'School management, simplified. Built for general and technical secondary schools in Benin.',
  'Cotonou, Littoral, Bénin': 'Cotonou, Littoral, Benin',
  'Cotonou, Littoral — République du Bénin': 'Cotonou, Littoral — Republic of Benin',
  "Conforme à l'arrêté n°029/MESTFP du 6 mai 2024": 'Compliant with Decree No. 029/MESTFP of May 6, 2024',
  '© 2026 Scolaris. Tous droits réservés.': '© 2026 Scolaris. All rights reserved.',

  // Accueil — Hero & Fenêtre interactive
  'Enseignement secondaire général & technique · Bénin': 'General & Technical Secondary Education · Benin',
  'Le logiciel de gestion scolaire bâti pour les collèges et lycées.':
    'School management software built for middle and high schools.',
  'Inscriptions, notes conformes aux coefficients MESTFP 2024, bulletins PDF signés par QR code, recouvrement en FCFA et suivi parental — réunis dans une interface claire, rapide et cloisonnée par rôle.':
    'Enrollments, MESTFP 2024 official grading coefficients, QR-signed PDF report cards, FCFA fee tracking and parent portal — unified in one clear, fast, role-secured platform.',
  'Établissement privé · Cotonou, Bénin': 'Private School · Cotonou, Benin',
  '14 séries MESTFP 2024': '14 MESTFP 2024 tracks',
  'Formation numérique · Cotonou': 'Digital Training · Cotonou',
  'app.scolaris.bj · Année scolaire 2025-2026': 'app.scolaris.bj · Academic Year 2025-2026',
  'Direction & Finances': 'Management & Finance',
  'Notes & Bulletins': 'Grades & Report Cards',
  'Espace Parents': 'Parent Portal',
  'Espace parents': 'Parent Portal',
  'Élèves actifs': 'Active students',
  '18 classes ouvertes': '18 open classes',
  'Moyenne établissement': 'School average',
  'Semestre 1 · Hors examens blancs': 'Semester 1 · Excluding mock exams',
  'Total encaissé': 'Total collected',
  'Taux de recouvrement : 91,2 %': 'Collection rate: 91.2%',
  'Alertes absences': 'Absence alerts',
  'Seuil : 3 absences non justifiées': 'Threshold: 3 unexcused absences',
  'Classe': 'Class',
  'Série': 'Track',
  'Effectif': 'Students',
  'Moyenne': 'Average',
  'Recouvrement': 'Collection',
  'Bulletins': 'Report Cards',
  'Publiés': 'Published',
  'Validés': 'Validated',
  '1er cycle': 'Lower secondary',
  'Série C': 'Track C',
  'Série D': 'Track D',
  'Technique G2': 'Technical G2',
  'Grille de saisie · 1ère C · Mathématiques (Coef. 6)': 'Grade sheet · 11th Grade C · Mathematics (Weight 6)',
  'Statut : Publiée': 'Status: Published',
  'Élève': 'Student',
  'Moy. Interros': 'Quiz Avg.',
  'Devoir 1': 'Exam 1',
  'Devoir 2': 'Exam 2',
  'Moy. Matière': 'Subject Avg.',
  'Règle appliquée automatiquement': 'Rule applied automatically',
  'Moyenne matière = (Moy. interrogations + Devoir 1 + Devoir 2) ÷ 3':
    'Subject average = (Quiz average + Exam 1 + Exam 2) ÷ 3',
  "Les coefficients officiels de l'arrêté MESTFP 2024 sont résolus selon le couple":
    'Official MESTFP 2024 coefficients are resolved automatically by',
  'Niveau + Série + Matière': 'Grade + Track + Subject',
  '. Une fois publié, le bulletin est figé dans un snapshot immuable.':
    '. Once published, the report card is locked in an immutable snapshot.',
  'Enfant sélectionné': 'Selected child',
  'Classe : 3ème A · Matricule 2026-00142': 'Class: 9th Grade A · ID 2026-00142',
  'Dernier bulletin publié : 14,33 / 20 (3e / 48)': 'Latest published report card: 14.33 / 20 (Rank 3 / 48)',
  'Situation financière (FCFA)': 'Financial status (FCFA)',
  '125 000 FCFA payés': '125,000 FCFA paid',
  'Reste à régler : 25 000 FCFA': 'Balance due: 25,000 FCFA',
  '3 reçus PDF vérifiables disponibles': '3 verifiable PDF receipts available',
  'Assiduité & Suivi': 'Attendance & Conduct',
  '0 absence non justifiée': '0 unexcused absences',
  '1 félicitation partagée par le conseil de classe': '1 commendation shared by the class council',
  "Combien d'élèves sont inscrits en 3ème et quels paiements restent impayés ?":
    'How many students are enrolled in 9th grade and what fees remain unpaid?',
  'ScolaBot · Données vérifiées Direction': 'ScolaBot · Verified Management Data',
  "(Compte Parent) Donne-moi les impayés des autres élèves de 3ème.":
    '(Parent account) Show me unpaid fees for other 9th grade students.',
  "Contrôle d'accès Scolaris": 'Scolaris Access Control',
  'Accès refusé : en tant que parent, vous ne pouvez consulter que les informations de vos propres enfants (bulletins publiés, absences et paiements).':
    'Access denied: as a parent, you may only view information for your own children (published report cards, absences and payments).',

  // Accueil — Repères & Métiers
  '14 séries': '14 tracks',
  'ESG (A1–D) & Lycées Techniques (E–G3)': 'General (A1–D) & Technical High Schools (E–G3)',
  '57 matières': '57 subjects',
  'Coefficients officiels MESTFP 2024': 'Official MESTFP 2024 coefficients',
  '10 rôles': '10 roles',
  "Du Directeur aux Parents d'élèves": 'From Principal to Parents',
  '9 modèles PDF': '9 PDF templates',
  'Logo du collège + QR code vérifiable': 'School crest + verifiable QR code',
  'Pensé pour chaque acteur': 'Built for every role',
  'Chaque responsable dispose exactement de son périmètre.':
    'Every staff member gets their exact scope.',
  "Contrairement aux outils génériques qui mélangent tout dans un seul menu, Scolaris reproduit l'organisation réelle d'un établissement secondaire.":
    'Unlike generic tools that mix everything into one menu, Scolaris mirrors the real organization of a secondary school.',
  'Direction & Comptabilité': 'Management & Accounting',
  'Suivez les effectifs et les encaissements FCFA au jour le jour':
    'Track enrollments and FCFA collections day by day',
  "Inscriptions, changements de classe, échéanciers de scolarité, remises, journal de caisse et relances d'impayés. Chaque reçu est numéroté, porte le logo de votre collège et inclut un QR code vérifiable.":
    'Enrollments, class transfers, tuition schedules, discounts, cash journal and payment reminders. Every receipt is numbered, carries your school crest and includes a verifiable QR code.',
  'Taux de recouvrement par classe': 'Collection rate by class',
  'Exports PDF A4 et CSV (Excel FR)': 'A4 PDF and Excel-ready CSV exports',
  'Rôles Directeur & Directeur adjoint': 'Principal & Vice-Principal roles',
  'Censeur & Enseignants': 'Academic Dean & Teachers',
  'Saisissez les notes une fois, les bulletins officiels suivent':
    'Enter grades once, official report cards follow automatically',
  "Les 14 séries (A1 à G3) et 57 matières officielles du Bénin sont préconfigurées avec les coefficients de l'arrêté MESTFP 2024. Les examens blancs restent isolés des moyennes officielles.":
    'All 14 tracks (A1 to G3) and 57 official subjects of Benin come preconfigured with MESTFP 2024 coefficients. Mock exams stay strictly isolated from official averages.',
  'Grille clavier rapide & mobile': 'Fast keyboard & mobile grade grid',
  'Formule (Moy. interros + D1 + D2) / 3': 'Formula (Quiz avg. + Exam 1 + Exam 2) / 3',
  'Snapshots figés dès la publication': 'Immutable snapshots upon publication',
  'Surveillant & Préfet de discipline': 'Attendance & Discipline Officers',
  "Maîtrisez l'assiduité et la conduite sans paperasse":
    'Manage attendance and student conduct without paperwork',
  "Appel de classe rapide, suivi des retards et absences justifiées ou non, alertes automatiques aux parents dès le seuil atteint et chronologie des faits marquants sur chaque fiche élève.":
    'Fast roll call, excused and unexcused absences, automated parent alerts when thresholds are crossed, and a full conduct timeline on every student profile.',
  "Seuil d'absences configurable": 'Configurable absence threshold',
  'Justification motivée tracée': 'Tracked reason for excused absences',
  'Accès strictement cloisonné (sans finances)': 'Strictly scoped access (no finance access)',
  "Parents d'élèves": 'Parents & Guardians',
  'Un suivi transparent sur téléphone pour chaque enfant':
    'Transparent mobile tracking for every child',
  "Un seul compte multi-enfants donne accès aux bulletins publiés en PDF, aux absences de la semaine, au solde exact de scolarité en FCFA et aux faits de suivi partagés par l'école.":
    'One multi-child account gives access to published PDF report cards, weekly absences, exact FCFA tuition balances and conduct updates shared by the school.',
  'Sélecteur multi-enfants': 'Multi-child switcher',
  'Reçus et bulletins téléchargeables': 'Downloadable receipts and report cards',
  "Aucune donnée d'un autre élève accessible": 'Zero access to other students\' data',

  // Accueil — Galerie Bénin & QR Code & FAQ & CTA
  'Ancré sur tout le territoire': 'Built for schools across Benin',
  'Collèges privés, lycées publics et élèves du Bénin.':
    'Private schools, public high schools and students across Benin.',
  'Élèves en uniforme kaki': 'Students in khaki uniforms',
  'République du Bénin · Suivi scolaire & assiduité': 'Republic of Benin · Academic & attendance tracking',
  'Apprenants': 'Students',
  'Cours Secondaire Notre-Dame': 'Cours Secondaire Notre-Dame',
  'Cotonou · Collège & Lycée privé': 'Cotonou · Private middle & high school',
  'Privé': 'Private',
  'Lycée Béhanzin': 'Lycée Béhanzin',
  'Porto-Novo · Enseignement secondaire public': 'Porto-Novo · Public secondary school',
  'Public': 'Public',
  'Lycée de Péhunco': 'Lycée de Péhunco',
  "Département de l'Atacora · Nord Bénin": 'Atacora Department · Northern Benin',
  'Zéro falsification': 'Zero forgery',
  'Chaque papier officiel porte votre insigne et un QR code vérifiable.':
    'Every official document carries your school crest and a verifiable QR code.',
  'Bulletins de notes, certificats de scolarité, attestations de réussite, cartes scolaires, reçus de paiement FCFA et états financiers : tous les PDF générés par Scolaris sont signés numériquement et vérifiables en ligne sans compte via un simple scan téléphone.':
    'Report cards, enrollment certificates, achievement certificates, student ID cards, FCFA payment receipts and financial statements: every PDF generated by Scolaris is digitally signed and publicly verifiable by phone scan without an account.',
  'Logo de votre établissement enregistré de manière permanente en base':
    'Your school crest permanently stored in the database',
  "Révocation administrative immédiate en cas d'erreur ou d'annulation":
    'Instant administrative revocation in case of error or cancellation',
  'Double authentification (2FA) pour protéger les comptes de direction':
    'Two-factor authentication (2FA) protecting management accounts',
  'République du Bénin · Enseignement Secondaire': 'Republic of Benin · Secondary Education',
  'Certificat de Scolarité Officiel': 'Official Enrollment Certificate',
  'Réf. DOC-2026-00418 · Année 2025-2026': 'Ref. DOC-2026-00418 · Year 2025-2026',
  'Apprenant': 'Student',
  'Matricule à vie': 'Lifetime ID',
  'Classe / Série': 'Class / Track',
  'Statut de vérification': 'Verification status',
  'Authentique & valide': 'Authentic & valid',
  'Questions fréquentes': 'Frequently Asked Questions',
  'Questions fréquentes.': 'Frequently Asked Questions.',
  'Réponses directes avant de déployer.': 'Direct answers before you deploy.',
  'Vous avez une question spécifique sur votre organisation ?':
    'Have a specific question about your school setup?',
  'Lire toute la FAQ →': 'Read full FAQ →',
  "Écrire à l'équipe →": 'Write to our team →',
  'Comment fonctionne Scolaris au quotidien dans un établissement ?':
    'How does Scolaris work day to day in a school?',
  "Scolaris s'utilise directement dans le navigateur (ordinateur ou smartphone), sans installation. Chaque membre du personnel se connecte avec ses identifiants et ne voit que les modules correspondant à sa fonction.":
    'Scolaris runs directly in any web browser (desktop or smartphone) with no installation. Each staff member signs in and sees only the modules matching their role.',
  'Les coefficients officiels de 2024 sont-ils déjà paramétrés ?':
    'Are the official 2024 grading coefficients preconfigured?',
  "Oui. L'arrêté n°029/MESTFP du 6 mai 2024 est intégré pour la 6ème, 5ème, 4ème, 3ème et les 14 séries de 2nde, 1ère et Terminale (ESG et Lycées Techniques), avec la possibilité d'ajouter des matières facultatives.":
    'Yes. Decree No. 029/MESTFP of May 6, 2024 is built in for grades 6 to 12 across all 14 general and technical tracks, with support for optional subjects.',
  'Comment sont sécurisés les bulletins, certificats et reçus ?':
    'How are report cards, certificates and receipts secured?',
  "Chaque document généré en PDF comporte un code QR unique relié à notre page publique de vérification. En le scannant, n'importe quel organisme peut confirmer que le document est authentique et non révoqué.":
    'Every generated PDF carries a unique QR code linked to our public verification page. Scanning it immediately confirms whether the document is authentic and active.',
  "Que peut faire l'assistant ScolaBot sans compromettre la confidentialité ?":
    'What can ScolaBot do without compromising privacy?',
  "ScolaBot interroge vos vraies données (moyennes, absences, impayés, effectifs) en passant systématiquement par le moteur de permissions côté serveur. Un parent ne voit que ses enfants ; un enseignant n'a jamais accès aux finances.":
    'ScolaBot queries your live data (averages, absences, unpaid fees, enrollment counts) strictly through the server-side permission engine. Parents only see their children; teachers never see financial data.',
  'Testez Scolaris avec la structure réelle de votre établissement.':
    "Test Scolaris with your school's real structure.",
  'Présentation de 30 minutes avec votre direction : classes, coefficients 2024, finances FCFA et ScolaBot.':
    '30-minute walkthrough with your leadership: classes, 2024 coefficients, FCFA finance and ScolaBot.',

  // À propos
  'Construire un outil sérieux pour les établissements scolaires du Bénin.':
    'Building a reliable platform for schools in Benin.',
  "Scolaris est née d'un constat simple sur le terrain : la plupart des collèges et lycées jonglent encore entre cahiers papier, fichiers Excel isolés et outils étrangers inadaptés aux règles officielles locales.":
    'Scolaris was born from a clear field observation: most middle and high schools still juggle paper registers, disconnected spreadsheets and foreign tools unsuited to local official rules.',
  'Élèves en uniforme · Lac Nokoué / Ganvié, Bénin': 'Students in uniform · Lake Nokoué / Ganvié, Benin',
  'Collège privé Notre-Dame des Apôtres · Gbégamey, Cotonou': 'Notre-Dame des Apôtres Private School · Gbégamey, Cotonou',
  'Notre mission': 'Our mission',
  'Rendre le pilotage quotidien simple, fiable et traçable.':
    'Make daily school management simple, reliable and traceable.',
  "Permettre au directeur, au censeur, au surveillant et aux enseignants de consacrer leur énergie à la réussite des élèves plutôt qu'aux recalculs manuels, aux recherches de dossiers et aux relances dispersées.":
    'Enable principals, deans, attendance officers and teachers to focus on student success instead of manual recalculations, lost folders and scattered reminders.',
  'Notre vision': 'Our vision',
  'Des établissements connectés, transparents et souverains sur leurs données.':
    'Connected, transparent schools with full ownership of their data.',
  "Généraliser les bulletins et certificats vérifiables par QR code, la transparence financière en FCFA et l'aide à la décision assistée par IA (ScolaBot) dans le respect strict de la vie privée de chaque élève.":
    'Make QR-verifiable report cards and certificates, FCFA financial transparency and AI-assisted decision-making (ScolaBot) standard while strictly protecting student privacy.',
  'Problèmes résolus': 'Problems solved',
  'Ce que Scolaris remplace concrètement dans un collège.':
    'What Scolaris concretely replaces in a school.',
  'Domaine': 'Area',
  'Gestion classique': 'Traditional process',
  'Avec Scolaris': 'With Scolaris',
  'Calcul des bulletins': 'Report card calculation',
  'Recouvrement des frais': 'Tuition fee collection',
  'Suivi parental': 'Parent communication',
  'Authenticité des pièces': 'Document authenticity',
  'Nos valeurs': 'Our values',
  'Quatre principes qui guident chaque fonctionnalité.':
    'Four principles guiding every feature.',
  'Rigueur académique': 'Academic rigor',
  'Clarté financière en FCFA': 'FCFA financial clarity',
  'Sécurité et cloisonnement': 'Security & isolation',
  'Usage terrain': 'Field usability',

  // Fonctionnalités
  'Architecture modulaire · 11 modules': 'Modular architecture · 11 modules',
  'Chaque besoin de votre établissement, couvert nativement.':
    'Every school need, covered natively.',
  "De l'inscription à l'édition des bulletins officiels et au suivi comptable FCFA, tous les modules partagent la même base de données en temps réel.":
    'From enrollment to official report cards and FCFA accounting, every module shares the same live database.',
  'Tous': 'All',
  'Pédagogie': 'Academics',
  'Scolarité': 'Student Affairs',
  'Finances': 'Finance',
  'Familles & IA': 'Families & AI',
  'Salle informatique · CEG Sègbèya, Cotonou': 'Computer Lab · CEG Sègbèya, Cotonou',
  "Collège privé Catholique d'Azovè · Terminale D, Couffo": 'Catholic Private School of Azovè · 12th Grade D, Couffo',
  'Gestion des élèves': 'Student Management',
  'Gestion des enseignants & encadrement': 'Teachers & Staff Management',
  'Gestion pédagogique (MESTFP 2024)': 'Academic Management (MESTFP 2024)',
  'Notes et évaluations': 'Grades & Assessments',
  'Emploi du temps & Vie scolaire': 'Timetable & Attendance',
  'Finances et paiements (FCFA)': 'Finance & Payments (FCFA)',
  'Bulletins et résultats': 'Report Cards & Results',
  'Communication & notifications': 'Communication & Notifications',
  'Statistiques & tableaux de bord': 'Analytics & Dashboards',
  'Assistant IA — ScolaBot': 'AI Assistant — ScolaBot',
  'Vous souhaitez voir ces modules sur un établissement test ?':
    'Want to see these modules on a demo school?',
  'Nous préparons une démonstration adaptée à vos séries et à votre effectif.':
    'We prepare a walkthrough tailored to your tracks and student count.',

  // Tarifs
  'Une tarification claire en FCFA, adaptée à votre effectif.':
    'Clear FCFA pricing tailored to your student count.',
  "Évaluez la plateforme gratuitement sur un établissement de démonstration, puis recevez un devis transparent calibré sur votre nombre d'élèves et les modules retenus.":
    'Evaluate the platform for free on a demo school, then receive a transparent quote tailored to your enrollment size and selected modules.',
  'Lycée Houffon · Abomey, Zou, Bénin': 'Lycée Houffon · Abomey, Zou, Benin',
  'Gratuit / Démo': 'Free / Demo',
  'Gratuit': 'Free',
  'Sur devis': 'Custom quote',
  'Recommandé': 'Recommended',
  'Session de démonstration': 'Demo session',
  'Facturation annuelle en FCFA': 'Annual billing in FCFA',
  'Formule la plus choisie': 'Most popular plan',
  'Accompagnement sur mesure': 'Tailored onboarding',
  'Comparatif détaillé des formules': 'Detailed plan comparison',
  'Module / Capacité': 'Module / Capability',
  'Démo': 'Demo',
  'Standard': 'Standard',
  'Professionnel': 'Professional',
  'Établissement': 'Institution',

  // Contact & FAQ
  'Parlons de votre établissement.': "Let's talk about your school.",
  'Demandez une démonstration guidée, un devis sur mesure en FCFA ou une réponse technique. Notre équipe basée à Cotonou vous répond sous 24 heures ouvrées.':
    'Request a guided demo, a custom FCFA quote or technical help. Our Cotonou-based team responds within 24 business hours.',
  'CEG Le Nokoué · Cotonou, Bénin': 'CEG Le Nokoué · Cotonou, Benin',
  'Téléphone': 'Phone',
  'WhatsApp Direct': 'Direct WhatsApp',
  'Ouvrir une conversation WhatsApp →': 'Start a WhatsApp chat →',
  'E-mail': 'Email',
  'Localisation': 'Location',
  'Disponibilité': 'Availability',
  'Lundi au Samedi · 08h00 – 18h00 (WAT)': 'Monday to Saturday · 8:00 AM – 6:00 PM (WAT)',
  'Nom complet *': 'Full name *',
  'Adresse e-mail *': 'Email address *',
  'Téléphone / WhatsApp': 'Phone / WhatsApp',
  'Objet *': 'Subject *',
  'Formule envisagée (optionnel)': 'Preferred plan (optional)',
  'Votre besoin *': 'Your message *',
  "Tout ce qu'il faut savoir sur le déploiement, la conformité MESTFP 2024, les paiements FCFA et la sécurité.":
    'Everything you need to know about deployment, MESTFP 2024 compliance, FCFA payments and security.',
  'Lycée Toffa 1er · Porto-Novo, Bénin': 'Lycée Toffa 1er · Porto-Novo, Benin',
  'Filtrer par mot-clé (paiements, 2FA, parents...)': 'Filter by keyword (payments, 2FA, parents...)',
  'Une question particulière sur votre établissement ?': 'Have a specific question about your school?',

  // Espace connecté
  "Vue d'ensemble": 'Overview',
  'Tableau de bord': 'Dashboard',
  'Établissements': 'Schools',
  'Directeurs & Équipes': 'Principals & Teams',
  'Élèves': 'Students',
  'Inscriptions': 'Enrollments',
  'Classes & Affectations': 'Classes & Assignments',
  'Vie scolaire & Discipline': 'Attendance & Discipline',
  'Finances & Frais': 'Finance & Fees',
  'Équipe & Rôles': 'Staff & Roles',
  'Paramètres & Alertes': 'Settings & Alerts',
  'Mes Classes': 'My Classes',
  'Évaluations': 'Assessments',
  'Saisie des Notes': 'Grade Entry',
  'Appel de Classe': 'Class Attendance',
  'Examens Blancs': 'Mock Exams',
  'Mes Enfants': 'My Children',
  'Absences & Retards': 'Absences & Tardies',
  'Notifications': 'Notifications',
  'Sécurité (2FA)': 'Security (2FA)',
  'Historique': 'History',
  'ScolaBot — Assistant Scolaris': 'ScolaBot — Scolaris Assistant',
  'Connecté en direct à vos données scolaires autorisées':
    'Connected live to your authorized school data',
  'Accès strictement limité à vos données autorisées.':
    'Access strictly limited to your authorized data.',
};

const RAW_FR_FON: Record<string, string> = {
  // Navigation & actions
  'Accueil': 'Bɛ̀bɛ̀',
  'Fonctionnalités': 'Azɔ̌ lɛ',
  'Tarifs': 'Axɔ́ lɛ',
  'Tarifs & Devis': 'Axɔ́ lɛ & Kɛ́n',
  'À propos': 'Mǐ wu',
  'À propos de Scolaris': 'Scolaris wu',
  'FAQ': 'Nùkanbyɔ́ lɛ',
  'Contact': 'Kàn nǔ byɔ́ mǐ',
  'Se connecter': 'Byɔ́ xɔ̀ mɛ',
  'Se connecter à mon espace': 'Byɔ́ xɔ̀ ce mɛ',
  'Connexion': 'Byɔ́ xɔ̀ mɛ',
  'Connexion établissement': 'Wemaxɔmɛ byɔ́ xɔ̀ mɛ',
  'Déconnexion': 'Tɔ́n sín xɔ̀ mɛ',
  'Mon espace': 'Xɔ̀ ce',
  'Demander une démo': 'Byɔ́ kpɔ́ndéwú',
  'Demander une démonstration': 'Byɔ́ kpɔ́ndéwú',
  'Planifier une démonstration': 'Tò kpɔ́ndéwú',
  'Demander un devis': 'Byɔ́ axɔ́kɛ́n',
  'Parler à un conseiller': 'Ɖɔ xó xá alɔdótɔ́',
  'Contacter notre équipe': 'Kàn nǔ byɔ́ azɔ̌watɔ́ mǐtɔn lɛ',
  'Voir les formules': 'Kpɔ́n axɔ́ lɛ',
  'Voir les 11 modules complets': 'Kpɔ́n azɔ̌ 11 lɛ bǐ',
  'Explorer les fonctionnalités': 'Kpɔ́n azɔ̌ lɛ',
  'Envoyer': 'Sɛ́ dó',
  'Envoyer la demande': 'Sɛ́ nùbyɔ́ dó',
  'Envoyer un message': 'Sɛ́ wɛn dó',
  'Envoyer une autre demande': 'Sɛ́ nùbyɔ́ ɖevo dó',
  'Annuler': 'Jó dó',
  'Enregistrer': "Wlǎn d'ayǐ",
  'Enregistrer les modifications': "Wlǎn ɖyɔɖyɔ lɛ d'ayǐ",
  'Modifier': 'Ɖyɔ́',
  'Supprimer': 'Súnsún',
  'Actualiser': 'Vɔ́ bló',
  'Fermer': 'Sú',
  'Nouveau': 'Yɔ̌yɔ́',
  'Rechercher': 'Ba',
  "Retour à l'accueil": 'Lɛ́kɔ wá bɛ̀bɛ̀',
  "Retourner à l'accueil": 'Lɛ́kɔ wá bɛ̀bɛ̀',

  // Footer
  'Produit': 'Azɔ̌wanú',
  'Entreprise': 'Azɔ̌xɔsa',
  'La gestion scolaire, simplement.': 'Wemaxɔmɛ tito, bɔkun.',
  "La gestion scolaire, simplement. Conçue pour les collèges et lycées d'enseignement général et technique au Bénin.":
    'Wemaxɔmɛ tito, bɔkun. È bló nú linsinmɛ wemaxɔmɛ lɛ bǐ ɖò Benɛ́.',
  'Cotonou, Littoral, Bénin': 'Kútɔ́nu, Littoral, Benɛ́',
  'Cotonou, Littoral — République du Bénin': 'Kútɔ́nu, Littoral — Benɛ́ to mɛ',
  "Conforme à l'arrêté n°029/MESTFP du 6 mai 2024": 'Sɔgbe xá sɛ́n n°029/MESTFP azǎn 6gɔ́ Nùxwasùn 2024 tɔn',
  '© 2026 Scolaris. Tous droits réservés.': '© 2026 Scolaris. Acɛ bǐ nyí mǐtɔn.',

  // Accueil — Hero & Fenêtre interactive
  'Enseignement secondaire général & technique · Bénin': 'Wemaxɔmɛ linsinmɛ tɔn · Benɛ́',
  'Le logiciel de gestion scolaire bâti pour les collèges et lycées.':
    'Azɔ̌wanú wemaxɔmɛ tito tɔn e è bló nú linsinmɛ wemaxɔmɛ lɛ é.',
  'Inscriptions, notes conformes aux coefficients MESTFP 2024, bulletins PDF signés par QR code, recouvrement en FCFA et suivi parental — réunis dans une interface claire, rapide et cloisonnée par rôle.':
    'Nyǐkɔ wlǎnwlǎn, kɛ́n sɔgbe xá MESTFP 2024, wema kɛ́n tɔn kpo QR code kpo, akwɛ́ FCFA kpíkpɔ́n kpo mɛjitɔ́ lɛ sín alɔdó kpo ɖò fí ɖokpo.',
  'Établissement privé · Cotonou, Bénin': 'Wemaxɔmɛ mɛɖesunɔ tɔn · Kútɔ́nu, Benɛ́',
  '14 séries MESTFP 2024': 'Alɔkpa 14 MESTFP 2024',
  'Formation numérique · Cotonou': 'Ɔdinatɛ́ɛ kplɔ́nkplɔ́n · Kútɔ́nu',
  'app.scolaris.bj · Année scolaire 2025-2026': 'app.scolaris.bj · Wemaxɔmɛ xwè 2025-2026',
  'Direction & Finances': 'Gǎnhɔnyitɔ́ & Akwɛ́',
  'Notes & Bulletins': 'Kɛ́n & Wema kɛ́n tɔn',
  'Espace Parents': 'Mɛjitɔ́ lɛ sín xɔ̀',
  'Espace parents': 'Mɛjitɔ́ lɛ sín xɔ̀',
  'Élèves actifs': 'Wemaxɔmɛví e ɖò azɔ̌ wà wɛ lɛ',
  '18 classes ouvertes': 'Xɔ̀ 18 hun',
  'Moyenne établissement': 'Wemaxɔmɛ sín kɛ́n tɛntin',
  'Semestre 1 · Hors examens blancs': 'Xwè-vlɔ 1 · Tɛ́nkpɔ́n kpɔ́ndéwú tɔn mɛ ǎ',
  'Total encaissé': 'Akwɛ́ e è yí bǐ é',
  'Taux de recouvrement : 91,2 %': 'Akwɛ́ yíyí : 91,2 %',
  'Alertes absences': 'Wɛn mɛ e ma wá ǎ lɛ tɔn',
  'Seuil : 3 absences non justifiées': 'Dogbó : azɔn 3 bɔ hwɛjijɔ ma ɖè ǎ',
  'Classe': 'Xɔ̀',
  'Série': 'Alɔkpa',
  'Effectif': 'Kɛ́n mɛ lɛ tɔn',
  'Moyenne': 'Kɛ́n tɛntin',
  'Recouvrement': 'Akwɛ́ yíyí',
  'Bulletins': 'Wema kɛ́n tɔn lɛ',
  'Publiés': 'È ɖè tɔ́n',
  'Validés': 'È sɔ́ kɛ́n',
  '14 séries': 'Alɔkpa 14',
  'ESG (A1–D) & Lycées Techniques (E–G3)': 'Wemaxɔmɛ (A1–D) & Azɔ̌kplɔ́nmɛ (E–G3)',
  '57 matières': 'Nǔkplɔ́nkplɔ́n 57',
  'Coefficients officiels MESTFP 2024': 'Kɛ́n sɛ́n tɔn MESTFP 2024',
  '10 rôles': 'Tɛn azɔ̌ tɔn 10',
  "Du Directeur aux Parents d'élèves": 'Sín Gǎn jí jɛ Mɛjitɔ́ lɛ jí',
  '9 modèles PDF': 'Wema PDF alɔkpa 9',
  'Logo du collège + QR code vérifiable': 'Wemaxɔmɛ wuntun + QR code',
  'Pensé pour chaque acteur': 'È bló nú mɛ ɖokpo ɖokpo',
  'Chaque responsable dispose exactement de son périmètre.':
    'Mɛ ɖokpo ɖokpo ɖó azɔ̌ tɔn pɛ́pɛ́.',
  "Contrairement aux outils génériques qui mélangent tout dans un seul menu, Scolaris reproduit l'organisation réelle d'un établissement secondaire.":
    'Scolaris nɔ zán tito jɔ tito wemaxɔmɛ Benɛ́ tɔn lɛ tɔn bɔ nǔ bǐ nɔ ɖò tɛn tɔn mɛ.',
  'Direction & Comptabilité': 'Gǎn lɛ & Akwɛ́kpɔ́ntɔ́',
  'Suivez les effectifs et les encaissements FCFA au jour le jour':
    'Kpɔ́n wemaxɔmɛví lɛ kpo akwɛ́ FCFA e è yí lɛ kpo gbè bǐ gbè',
  'Censeur & Enseignants': 'Mɛsi gǎn & Mɛsi lɛ',
  'Saisissez les notes une fois, les bulletins officiels suivent':
    'Wlǎn kɛ́n lɛ azɔn ɖokpo, wema kɛ́n tɔn lɛ nɔ jɛ gudo tɔn',
  'Surveillant & Préfet de discipline': 'Nùkpɔ́ntɔ́ & Sɛ́nkpɔ́ntɔ́',
  "Maîtrisez l'assiduité et la conduite sans paperasse":
    'Kpɔ́n mɛ e wá lɛ kpo walɔ wemaxɔmɛví lɛ tɔn kpo ma zán wema gégé',
  "Parents d'élèves": 'Wemaxɔmɛví lɛ sín mɛjitɔ́ lɛ',
  'Un suivi transparent sur téléphone pour chaque enfant':
    'Kpɔ́n vǐ towe ɖokpo ɖokpo sín azɔ̌ ɖò alokan towe jí',
  'Ancré sur tout le territoire': 'Ɖò Benɛ́ to bǐ mɛ',
  'Collèges privés, lycées publics et élèves du Bénin.':
    'Wemaxɔmɛ mɛɖesunɔ tɔn lɛ, axɔsu tɔn lɛ kpo wemaxɔmɛví Benɛ́ tɔn lɛ kpo.',
  'Élèves en uniforme kaki': 'Wemaxɔmɛví lɛ ɖò avɔ kaki mɛ',
  'République du Bénin · Suivi scolaire & assiduité': 'Benɛ́ to · Wemaxɔmɛví lɛ kpíkpɔ́n',
  'Apprenants': 'Wemaxɔmɛví lɛ',
  'Cotonou · Collège & Lycée privé': 'Kútɔ́nu · Wemaxɔmɛ mɛɖesunɔ tɔn',
  'Privé': 'Mɛɖesunɔ tɔn',
  'Porto-Novo · Enseignement secondaire public': 'Xɔ̀gbónu · Axɔsu wemaxɔmɛ',
  'Public': 'Axɔsu tɔn',
  "Département de l'Atacora · Nord Bénin": 'Atakora · Totaligbé Benɛ́ tɔn',
  'Zéro falsification': 'Mɛɖé sixu bló adingban ǎ',
  'Chaque papier officiel porte votre insigne et un QR code vérifiable.':
    'Wema ɖokpo ɖokpo ɖó wemaxɔmɛ sín wuntun kpo QR code e è sixu kpɔ́n é kpo.',
  'Certificat de Scolarité Officiel': 'Wema Wemaxɔmɛví Tɔn',
  'Apprenant': 'Wemaxɔmɛví',
  'Matricule à vie': 'Kɛ́n nyǐkɔ tɔn',
  'Classe / Série': 'Xɔ̀ / Alɔkpa',
  'Statut de vérification': 'Kpɔ́ndéwú sín ninɔmɛ',
  'Authentique & valide': 'Nǔ jɔ nǔ & sɔgbe',
  'Questions fréquentes': 'Nùkanbyɔ́ e nɔ wá hwɛhwɛ lɛ',
  'Questions fréquentes.': 'Nùkanbyɔ́ e nɔ wá hwɛhwɛ lɛ.',
  'Réponses directes avant de déployer.': 'Xósin tlɔlɔ cóbɔ a na bɛ́.',
  'Vous avez une question spécifique sur votre organisation ?':
    'A ɖó nùkanbyɔ́ ɖé dó wemaxɔmɛ towe wu à ?',
  'Lire toute la FAQ →': 'Xà nùkanbyɔ́ lɛ bǐ →',
  "Écrire à l'équipe →": 'Wlǎn wɛn sɛ́ dó mǐ →',
  'Testez Scolaris avec la structure réelle de votre établissement.':
    'Tɛ́n Scolaris kpɔ́n xá wemaxɔmɛ towe sín tito.',
  'Présentation de 30 minutes avec votre direction : classes, coefficients 2024, finances FCFA et ScolaBot.':
    'Kpɔ́ndéwú cɛju 30 tɔn xá gǎn towe lɛ : xɔ̀ lɛ, kɛ́n 2024, akwɛ́ FCFA kpo ScolaBot kpo.',

  // À propos, Fonctionnalités, Tarifs, Contact, FAQ
  'Construire un outil sérieux pour les établissements scolaires du Bénin.':
    'Bló azɔ̌wanú ɖagbe ɖé nú Benɛ́ sín wemaxɔmɛ lɛ.',
  'Notre mission': 'Azɔ̌ mǐtɔn',
  'Notre vision': 'Nǔ e mǐ jló na mɔ é',
  'Nos valeurs': 'Walɔ ɖagbe mǐtɔn lɛ',
  'Problèmes résolus': 'Tagba e è ɖeɖɛ lɛ é',
  'Ce que Scolaris remplace concrètement dans un collège.':
    'Nǔ e Scolaris nɔ ɖyɔ́ ɖò wemaxɔmɛ mɛ é.',
  'Quatre principes qui guident chaque fonctionnalité.':
    'Sɛ́n ɛnɛ e nɔ xlɛ́ ali azɔ̌ mǐtɔn lɛ é.',
  'Architecture modulaire · 11 modules': 'Azɔ̌ alɔkpa 11 ɖò fí ɖokpo',
  'Chaque besoin de votre établissement, couvert nativement.':
    'Nǔ e wemaxɔmɛ towe ɖó hudo tɔn lɛ bǐ ɖò fí.',
  'Tous': 'Bǐ',
  'Pédagogie': 'Nǔkplɔ́nkplɔ́n',
  'Scolarité': 'Wemaxɔmɛví lɛ',
  'Finances': 'Akwɛ́',
  'Familles & IA': 'Xwedó & ScolaBot',
  'Gestion des élèves': 'Wemaxɔmɛví lɛ sín tito',
  'Gestion des enseignants & encadrement': 'Mɛsi lɛ kpo gǎn lɛ kpo',
  'Gestion pédagogique (MESTFP 2024)': 'Nǔkplɔ́nkplɔ́n tito (MESTFP 2024)',
  'Notes et évaluations': 'Kɛ́n lɛ & Tɛ́nkpɔ́n lɛ',
  'Emploi du temps & Vie scolaire': 'Ganmɛ & Wemaxɔmɛ gbɛzán',
  'Finances et paiements (FCFA)': 'Akwɛ́ & Axɔ́ súsu (FCFA)',
  'Bulletins et résultats': 'Wema kɛ́n tɔn lɛ',
  'Communication & notifications': 'Wɛn sɛ́dó',
  'Statistiques & tableaux de bord': 'Kɛ́n kpíkpɔ́n',
  'Assistant IA — ScolaBot': 'Alɔdótɔ́ ScolaBot',
  'Une tarification claire en FCFA, adaptée à votre effectif.':
    'Axɔ́ ɖò FCFA mɛ, sɔgbe xá wemaxɔmɛví towe lɛ sín kɛ́n.',
  'Gratuit / Démo': 'Vɔ̌nu / Kpɔ́ndéwú',
  'Gratuit': 'Vɔ̌nu',
  'Sur devis': 'Sɔgbe xá wemaxɔmɛ',
  'Recommandé': 'E nyɔ́ hú bǐ',
  'Comparatif détaillé des formules': 'Jlɛ̌ axɔ́ lɛ kpɔ́n',
  'Parlons de votre établissement.': 'Mǐ ni ɖɔ xó dó wemaxɔmɛ towe wu.',
  'Téléphone': 'Alokan',
  'WhatsApp Direct': 'WhatsApp tlɔlɔ',
  'Ouvrir une conversation WhatsApp →': 'Hun xóɖɔɖókpɔ́ ɖò WhatsApp jí →',
  'E-mail': 'Imɛ́lu',
  'Localisation': 'Fí e mǐ ɖè é',
  'Disponibilité': 'Ganmɛ azɔ̌ tɔn',
  'Nom complet *': 'Nyǐkɔ towe bǐ *',
  'Adresse e-mail *': 'Imɛ́lu towe *',
  'Téléphone / WhatsApp': 'Alokan / WhatsApp',
  'Établissement': 'Wemaxɔmɛ',
  'Objet *': 'Nǔ e wu a wlan é *',
  'Formule envisagée (optionnel)': 'Axɔ́ e a jló é',
  'Votre besoin *': 'Wɛn towe *',

  // Espace connecté
  "Vue d'ensemble": 'Nǔ bǐ kpɔ́n',
  'Tableau de bord': 'Nǔkplɔ́nkplɔ́n kɛ́n',
  'Établissements': 'Wemaxɔmɛ lɛ',
  'Directeurs & Équipes': 'Gǎn lɛ & Azɔ̌watɔ́ lɛ',
  'Élèves': 'Wemaxɔmɛví lɛ',
  'Inscriptions': 'Nyǐkɔ wlǎnwlǎn',
  'Classes & Affectations': 'Xɔ̀ lɛ & Azɔ̌',
  'Vie scolaire & Discipline': 'Wemaxɔmɛ gbɛzán & Sɛ́n',
  'Finances & Frais': 'Akwɛ́ & Wemaxɔmɛ kwɛ́',
  'Équipe & Rôles': 'Azɔ̌watɔ́ lɛ & Tɛn yetɔn',
  'Paramètres & Alertes': 'Tito & Wɛn',
  'Mes Classes': 'Xɔ̀ ce lɛ',
  'Évaluations': 'Tɛ́nkpɔ́n lɛ',
  'Saisie des Notes': 'Wlǎn kɛ́n lɛ',
  'Appel de Classe': 'Ylɔ́ nyǐkɔ',
  'Examens Blancs': 'Tɛ́nkpɔ́n kpɔ́ndéwú tɔn',
  'Mes Enfants': 'Vǐ ce lɛ',
  'Absences & Retards': 'Mɛ e ma wá ǎ lɛ',
  'Notifications': 'Wɛn lɛ',
  'Sécurité (2FA)': 'Ayijayǐ (2FA)',
  'Historique': 'Tan',
  'ScolaBot — Assistant Scolaris': 'ScolaBot — Alɔdótɔ́ Scolaris tɔn',
  'Connecté en direct à vos données scolaires autorisées':
    'É ɖò nǔ wemaxɔmɛ towe tɔn lɛ kpɔ́n wɛ tlɔlɔ',
  'Accès strictement limité à vos données autorisées.':
    'Nǔ e è na gbè we lɛ kɛɖɛ wɛ a na mɔ.',
};

// Construire les tables normalisées (espaces & apostrophes unifiés) + index insensible à la casse
export const DICT_FR_EN: Record<string, string> = {};
export const DICT_FR_EN_LOWER: Record<string, string> = {};
for (const [k, v] of Object.entries({ ...RAW_FR_EN, ...HOMEPAGE_FR_EN })) {
  const nk = normalizeI18nKey(k);
  DICT_FR_EN[nk] = v;
  DICT_FR_EN_LOWER[nk.toLowerCase()] = v;
}

export const DICT_FR_FON: Record<string, string> = {};
export const DICT_FR_FON_LOWER: Record<string, string> = {};
for (const [k, v] of Object.entries({ ...RAW_FR_FON, ...HOMEPAGE_FR_FON })) {
  const nk = normalizeI18nKey(k);
  DICT_FR_FON[nk] = v;
  DICT_FR_FON_LOWER[nk.toLowerCase()] = v;
}

const FON_PHRASE_RULES: Array<[RegExp, string]> = [
  [/\bAnnée scolaire\b/gi, 'Wemaxɔmɛ xwè'],
  [/\bcollèges et lycées\b/gi, 'linsinmɛ wemaxɔmɛ lɛ'],
  [/\bétablissements\b/gi, 'wemaxɔmɛ lɛ'],
  [/\bétablissement\b/gi, 'wemaxɔmɛ'],
  [/\bcollège\b/gi, 'wemaxɔmɛ'],
  [/\blycée\b/gi, 'linsinmɛ wemaxɔmɛ'],
  [/\bélèves\b/gi, 'wemaxɔmɛví lɛ'],
  [/\bélève\b/gi, 'wemaxɔmɛví'],
  [/\bapprenants\b/gi, 'wemaxɔmɛví lɛ'],
  [/\benseignants\b/gi, 'mɛsi lɛ'],
  [/\benseignant\b/gi, 'mɛsi'],
  [/\bparents\b/gi, 'mɛjitɔ́ lɛ'],
  [/\bparent\b/gi, 'mɛjitɔ́'],
  [/\bdirecteur\b/gi, 'wemaxɔmɛ gǎn'],
  [/\bdirection\b/gi, 'gǎnhɔnyitɔ́'],
  [/\bbulletins\b/gi, 'wema kɛ́n tɔn lɛ'],
  [/\bbulletin\b/gi, 'wema kɛ́n tɔn'],
  [/\bmoyenne générale\b/gi, 'kɛ́n tɛntin bǐ tɔn'],
  [/\bmoyennes\b/gi, 'kɛ́n tɛntin lɛ'],
  [/\bmoyenne\b/gi, 'kɛ́n tɛntin'],
  [/\babsences non justifiées\b/gi, 'mɛ e ma wá ǎ bɔ hwɛjijɔ ma ɖè ǎ lɛ'],
  [/\babsences\b/gi, 'mɛ e ma wá ǎ lɛ'],
  [/\babsence\b/gi, 'ma-wá'],
  [/\bretards\b/gi, 'gúdo-wá lɛ'],
  [/\bpaiements\b/gi, 'akwɛ́ súsu lɛ'],
  [/\bpaiement\b/gi, 'akwɛ́ súsu'],
  [/\bimpayés\b/gi, 'axɔ́ e kpò lɛ'],
  [/\bimpayé\b/gi, 'axɔ́ e kpò é'],
  [/\breste à payer\b/gi, 'akwɛ́ e kpò na sú é'],
  [/\breste à recouvrer\b/gi, 'akwɛ́ e kpò na yí é'],
  [/\bfrais de scolarité\b/gi, 'wemaxɔmɛ kwɛ́'],
  [/\bclasses\b/gi, 'xɔ̀ lɛ'],
  [/\bclasse\b/gi, 'xɔ̀'],
  [/\bmatières\b/gi, 'nǔkplɔ́nkplɔ́n lɛ'],
  [/\bmatière\b/gi, 'nǔkplɔ́nkplɔ́n'],
  [/\bnotes\b/gi, 'kɛ́n lɛ'],
  [/\bnote\b/gi, 'kɛ́n'],
  [/\bdevoirs\b/gi, 'tɛ́nkpɔ́n lɛ'],
  [/\bdevoir\b/gi, 'tɛ́nkpɔ́n'],
  [/\binterrogations\b/gi, 'nùkanbyɔ́ tɛ́nkpɔ́n lɛ'],
  [/\bcoefficients\b/gi, 'kɛ́n jǐyì tɔn lɛ'],
  [/\bcoefficient\b/gi, 'kɛ́n jǐyì tɔn'],
  [/\brésultats\b/gi, 'kɛ́n lɛ'],
  [/\brésultat\b/gi, 'kɛ́n'],
  [/\bnotifications\b/gi, 'wɛn lɛ'],
  [/\bnotification\b/gi, 'wɛn'],
  [/\bdocuments\b/gi, 'wema lɛ'],
  [/\bdocument\b/gi, 'wema'],
  [/\breçus\b/gi, 'akwɛ́ wema lɛ'],
  [/\breçu\b/gi, 'akwɛ́ wema'],
  [/\bstatistiques\b/gi, 'kɛ́n kpíkpɔ́n'],
  [/\btableau de bord\b/gi, 'kɛ́n kpíkpɔ́n'],
  [/\bquestions\b/gi, 'nùkanbyɔ́ lɛ'],
  [/\bquestion\b/gi, 'nùkanbyɔ́'],
  [/\bréponses\b/gi, 'xósin lɛ'],
  [/\bréponse\b/gi, 'xósin'],
  [/\bchargement\b/gi, 'é ɖò wíwá wɛ'],
  [/\berreur\b/gi, 'nǔ nyanya'],
  [/\bbonjour\b/gi, 'a fɔ́n ganjí à'],
  [/\bmerci\b/gi, 'a wǎn nú we'],
  [/\btélécharger\b/gi, 'yí wema'],
  [/\bajouter\b/gi, 'gɔ́ na'],
  [/\bcréer\b/gi, 'bló'],
  [/\bsécurisées\b/gi, 'ɖò ayijayǐ mɛ'],
  [/\bsécurisé\b/gi, 'ɖò ayijayǐ mɛ'],
  [/\bplateforme\b/gi, 'azɔ̌wanú'],
  [/\binscriptions\b/gi, 'nyǐkɔ wlǎnwlǎn'],
  [/\binscription\b/gi, 'nyǐkɔ wlǎnwlǎn'],
  [/\bséries\b/gi, 'alɔkpa lɛ'],
  [/\bsérie\b/gi, 'alɔkpa'],
  [/\bformules\b/gi, 'axɔ́ lɛ'],
  [/\bformule\b/gi, 'axɔ́'],
  [/\bgratuit\b/gi, 'vɔ̌nu'],
  [/\bdémonstration\b/gi, 'kpɔ́ndéwú'],
  [/\bdevis\b/gi, 'axɔ́kɛ́n'],
  [/\bbénin\b/gi, 'Benɛ́'],
];

export const translateWithFonRules = (text: string): string => {
  let out = text;
  for (const [regex, replacement] of FON_PHRASE_RULES) {
    out = out.replace(regex, replacement);
  }
  return out;
};
