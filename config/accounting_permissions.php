<?php

return [
    // Rôles
    'roles' => [
        'super_admin' => 'Super Administrateur de la plateforme', // Peut gérer tout, y compris les comptes Company
        'admin'       => 'Administrateur de Compagnie (Sous-Admin Comptabilité)', // Peut gérer les utilisateurs et les paramètres de sa Company
        'comptable'   => 'Comptable avec toutes les habilitations',
        'auditeur'    => 'Accès lecture seule aux rapports',
    ],

    // Habilitations (Permissions spécifiques)
    'permissions' => [
        'Administration Interne (Super Admin)' => [
            'superadmin.secondary.index' => 'Gestion de l\'Administration Interne',
        ],
        'Pilotage (Super Admin)' => [
            'superadmin.dashboard' => 'Tableau de bord SuperAdmin',
            'superadmin.activite' => 'Activité & performance',
        ],
        'Gouvernance (Super Admin)' => [
            'superadmin.entities' => 'Gestion des Entités',
            'superadmin.companies.create' => 'Créer Entreprise',
            'superadmin.accounting.index' => 'Gestion des Comptabilités',
            'superadmin.accounting.create' => 'Créer Comptabilité',
            'superadmin.users' => 'Gestion Utilisateurs',
            'superadmin.users.create' => 'Créer Comptable',
            'superadmin.admins.create' => 'Créer Administrateur',
            'superadmin.switch' => 'Switch Entreprise',
        ],
        'Opérations (Super Admin)' => [
            'superadmin.accounting.index' => 'Comptabilités (Super Admin)',
            'superadmin.access' => 'Contrôle d\'Accès',
        ],
        // ------------------------------------------------------------------
        // Catalogue des habilitations d'une comptabilité.
        //
        // Une section = une rubrique du menu, dans l'ordre du menu. Une clé =
        // un droit réellement vérifié (lien du menu et/ou middleware
        // `permission:` de la route). Les pages ouvertes par chaque clé sont
        // décrites plus bas dans 'pages' ; le test HabilitationsCatalogueTest
        // vérifie que chaque route citée existe et que chaque clé exigée par
        // une route figure ici. Pour ajouter une page : ajouter sa clé ici et
        // dans 'pages', puis la protéger dans routes/web.php et le menu.
        // ------------------------------------------------------------------
        'Pilotage' => [
            'admin.performance' => 'Tableau de bord Admin',
            'compta.dashboard' => 'Tableau de bord personnel',
            'notifications.index' => 'Messages et notifications',
        ],
        'Traitement' => [
            'modal_saisie_direct' => 'Nouvelle saisie',
            'accounting_entry_list' => 'Écritures, journaux et lettrage',
            'plan_tiers' => 'Hub des tiers',
            'ecriture.rejected' => 'Rejets & brouillons : écritures rejetées',
            'brouillons.index' => 'Rejets & brouillons : brouillons',
            'exercice_comptable' => 'Exercices comptables',
            'compta.create' => 'Ouvrir un exercice comptable',
            'immobilisations.index' => 'Immobilisations',
        ],
        'Analytique' => [
            'analytique.axes.index' => 'Axes analytiques',
            'analytique.sections.index' => 'Sections analytiques',
            'analytique.regles.index' => 'Règles de ventilation',
            'analytique.balance' => 'Balance analytique',
            'analytique.grand_livre' => 'Grand livre analytique',
            'analytique.resultat' => 'Résultat analytique',
        ],
        'Rapports' => [
            'accounting_ledger' => 'Grand livre (général et tiers)',
            'accounting_balance' => 'Balance (générale et tiers)',
        ],
        'États financiers' => [
            'bilan' => 'Bilan, TFT et liasse fiscale',
            'compte_resultat' => 'Compte de résultat et résultat mensuel',
            'liasse.ouverture.reconstruire' => 'Liasse fiscale : reconstruire la colonne N-1 à partir des à-nouveaux (lancer, relancer, annuler)',
        ],
        'Paramétrage comptable' => [
            'compagny_information' => 'Paramètres : fiche entreprise, identification fiscale, liaison',
            'admin.config.plan_comptable' => 'Modèle de plan comptable',
            'admin.config.plan_tiers' => 'Modèle de plan tiers',
            'admin.config.journals' => 'Modèle des journaux',
            'admin.config.tresorerie_posts' => 'Postes de trésorerie',
        ],
        'Import / Export' => [
            'admin.config.external_import' => 'Importation de données',
            'admin.export.hub' => 'Exportation de données',
        ],
        'Gouvernance' => [
            'user_management' => 'Équipe & accès : liste des membres',
            'admin.habilitations.index' => 'Équipe & accès : modifier les habilitations',
            'admin.admins.create' => 'Équipe & accès : ajouter un utilisateur',
            'admin.access' => 'Contrôle d\'accès',
            'admin.audit' => 'Contrôle & audit',
        ],
        'Gestion des tâches' => [
            'admin.tasks.index' => 'Tâches & validations : confier des tâches',
            'tasks.view_daily' => 'Tâches & validations : mes tâches',
            'admin.approvals' => 'Tâches & validations : valider les écritures',
        ],
    ],

    // Pages ouvertes par chaque habilitation (nom de route => libellé).
    // Sert à l'affichage (« ouvre : … ») et au contrôle de cohérence du test.
    'pages' => [
        'admin.performance' => ['admin.performance' => 'Tableau de bord Admin'],
        'compta.dashboard' => ['compta.dashboard' => 'Tableau de bord', 'comptable.comptdashboard' => 'Tableau de bord comptable'],
        'notifications.index' => ['notifications.index' => 'Messages et notifications'],
        'modal_saisie_direct' => ['accounting_entry_real' => 'Nouvelle saisie'],
        'accounting_entry_list' => ['accounting_entry_list' => 'Liste des écritures', 'ecriture.hub' => 'Hub des journaux', 'lettrage.index' => 'Lettrage des tiers'],
        'plan_tiers' => ['plan_tiers.hub' => 'Hub des tiers'],
        'ecriture.rejected' => ['ecriture.a_reprendre' => 'Rejets & brouillons : écritures rejetées'],
        'brouillons.index' => ['ecriture.a_reprendre' => 'Rejets & brouillons : brouillons'],
        'exercice_comptable' => ['exercice_comptable' => 'Exercices comptables'],
        'compta.create' => ['compta.create' => 'Ouverture d\'un exercice'],
        'immobilisations.index' => ['immobilisations.index' => 'Immobilisations'],
        'analytique.axes.index' => ['analytique.axes.index' => 'Axes'],
        'analytique.sections.index' => ['analytique.sections.index' => 'Sections'],
        'analytique.regles.index' => ['analytique.regles.index' => 'Règles de ventilation'],
        'analytique.balance' => ['analytique.balance' => 'Balance analytique'],
        'analytique.grand_livre' => ['analytique.grand_livre' => 'Grand livre analytique'],
        'analytique.resultat' => ['analytique.resultat' => 'Résultat analytique'],
        'accounting_ledger' => ['accounting_ledger' => 'Grand livre', 'accounting_ledger_tiers' => 'Grand livre des tiers'],
        'accounting_balance' => ['accounting_balance' => 'Balance', 'accounting_balance_tiers' => 'Balance des tiers'],
        'bilan' => ['reporting.bilan' => 'Bilan', 'reporting.tft' => 'TFT', 'reporting.tft_personalized' => 'TFT personnalisé', 'reporting.liasse.regime' => 'Liasse fiscale', 'reporting.liasse.xml' => 'Fichier XML DGI'],
        'compte_resultat' => ['reporting.resultat' => 'Compte de résultat', 'reporting.monthly_resultat' => 'Résultat mensuel'],
        'liasse.ouverture.reconstruire' => ['reporting.liasse.regime' => 'Liasse fiscale : reconstruction de la colonne N-1'],
        'compagny_information' => ['compagny_information' => 'Fiche entreprise'],
        'admin.config.plan_comptable' => ['admin.config.plan_comptable' => 'Modèle de plan comptable'],
        'admin.config.plan_tiers' => ['admin.config.plan_tiers' => 'Modèle de plan tiers'],
        'admin.config.journals' => ['admin.config.journals' => 'Modèle des journaux'],
        'admin.config.tresorerie_posts' => ['admin.config.tresorerie_posts' => 'Postes de trésorerie'],
        'admin.config.external_import' => ['admin.config.external_import' => 'Importation de données'],
        'admin.export.hub' => ['admin.export.hub' => 'Exportation de données'],
        'user_management' => ['user_management' => 'Équipe & accès'],
        'admin.habilitations.index' => ['user_management' => 'Onglet Habilitations'],
        'admin.admins.create' => ['user_management' => 'Onglet Ajouter un utilisateur'],
        'admin.access' => ['admin.access' => 'Contrôle d\'accès'],
        'admin.audit' => ['admin.controle' => 'Contrôle & audit (journal, IA, éléments supprimés)', 'admin.imports.annulation' => 'Annulation d\'imports'],
        'admin.tasks.index' => ['admin.taches' => 'Tâches & validations : tâches confiées'],
        'tasks.view_daily' => ['admin.taches' => 'Tâches & validations : mes tâches'],
        'admin.approvals' => ['admin.taches' => 'Tâches & validations : validations'],
    ],

    // Pages ouvertes à tout membre de la comptabilité, sans habilitation.
    // Affichées pour information dans l'écran des habilitations.
    'pages_libres' => [
        'Traitement' => [
            'ecriture.bulk-scan' => 'Centre de scan',
            'excel_ia.index' => 'Analyse comptable IA',
            'admin.ia.chat' => 'Assistant IA',
            'rapprochement.index' => 'Rapprochement bancaire',
        ],
        'Correction Écriture' => [
            'adjustment.duplicates' => 'Détection de doublons',
            'adjustment.bulk_edit' => 'Modification par lot',
            'adjustment.reimputation' => 'Réimputation',
            'adjustment.copie' => 'Copie d\'écritures',
        ],
        'Analytique' => [
            'analytique.rapport' => 'Rapport analytique',
            'analytique.etats' => 'États analytiques',
        ],
    ],

    // Préréglages proposés à la création d'un utilisateur (cases pré-cochées).
    'role_permissions_map' => [
        'admin_secondaire' => [
            'admin.performance', 'compta.dashboard', 'notifications.index',
            'user_management', 'admin.habilitations.index', 'admin.admins.create', 'admin.access', 'admin.audit',
            'admin.tasks.index', 'tasks.view_daily', 'admin.approvals',
        ],
        'collaborateur' => [
            'compta.dashboard', 'notifications.index', 'modal_saisie_direct', 'accounting_entry_list', 'plan_tiers',
            'ecriture.rejected', 'brouillons.index', 'immobilisations.index',
            'accounting_ledger', 'accounting_balance', 'tasks.view_daily',
            'analytique.axes.index', 'analytique.sections.index', 'analytique.regles.index',
            'analytique.balance', 'analytique.grand_livre', 'analytique.resultat',
        ],
    ],
];
