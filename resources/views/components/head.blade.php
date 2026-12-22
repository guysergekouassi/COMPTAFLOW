<head>
    <meta charset="utf-8" />
    <meta name="viewport"
        content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $page_title ?? 'Flow Compta' }}</title>
    <meta name="description" content="" />

    <!-- Font Awesome pour le nouveau design -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Police Inter pour le nouveau design -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap (conservé pour compatibilité) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">

    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/css/bootstrap-select.min.css">

    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/@ttskch/select2-bootstrap4-theme@1.5.2/dist/select2-bootstrap4.min.css">

    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/favicon/favicon.ico') }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700&display=swap"
        rel="stylesheet" />
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/boxicons/2.1.4/css/boxicons.min.css" rel="stylesheet"
        media="print" onload="this.media='all'">
    <noscript>
        <link href="https://cdnjs.cloudflare.com/ajax/libs/boxicons/2.1.4/css/boxicons.min.css" rel="stylesheet">
    </noscript>
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/core.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/demo.css') }}" />

    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/select/1.7.0/css/select.bootstrap5.min.css">

    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/apex-charts/apex-charts.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/premium_admin.css') }}" />

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Core JS (Moved to head for guaranteed availability) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- DataTables CSS & JS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>

    <!-- Bootstrap Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>

    <script src="{{ asset('assets/vendor/js/helpers.js') }}"></script>
    <script src="{{ asset('assets/js/config.js') }}"></script>

    {{-- Coupures réseau, session expirée, erreurs serveur : messages clairs partout. --}}
    @include('components.connexion_instable')

    @vite(['resources/css/app.css'])

    <style>
        /* En-têtes sombres des fenêtres : leur couleur ne dépend pas de la
           feuille Tailwind compilée. Sur un serveur dont la compilation est
           ancienne, « bg-emerald-900 » manquait : l'en-tête restait blanc et
           le titre, écrit en blanc, disparaissait. */
        .modal-header.bg-emerald-900 { background-color: #064e3b !important; }
        .modal-header.bg-slate-900 { background-color: #0f172a !important; }
        .modal-header.bg-emerald-900 .modal-title,
        .modal-header.bg-slate-900 .modal-title { color: #ffffff !important; }

        /* Fonds employés par les pages mais absents de la feuille compilée des
           serveurs : une coche ou un point de couleur y restait blanc sur
           blanc. Posés dans la couche « utilities » de Tailwind, ils ne
           passent devant aucune autre règle (hover:, Bootstrap, thème). */
        @layer utilities {
            .bg-emerald-500 { background-color: #10b981; }
            .bg-rose-500 { background-color: #f43f5e; }
            .bg-amber-500 { background-color: #f59e0b; }
            .bg-indigo-600 { background-color: #4f46e5; }
        }

        /* « bg-soft-primary » n'existe ni dans Bootstrap ni dans le thème : le
           badge gardait son fond violet plein, de la même couleur que son texte. */
        .badge.bg-soft-primary {
            background-color: #eff6ff;
            color: #1d4ed8 !important;
        }
    </style>

    @include('components.echelle_affichage')

    {{-- Animation saisonnière (décembre) : tout est dans ce fichier, facile à retirer. --}}
    @include('components.noel')

    <style>
        /* Styles globaux pour le nouveau design */
        body {
            font-family: 'Inter', sans-serif;
            background: #f9fafb;
        }

        /*
         * Barre de défilement globale.
         * NE PAS remettre `::-webkit-scrollbar { display: none }` ici : cette règle
         * s'appliquait à TOUS les éléments et annulait les barres de défilement
         * personnalisées définies ailleurs (sidebar, modales, tableaux Balance /
         * Grand Livre, chat IA...). Les `width` déclarés localement s'appliquaient
         * bien, mais le `display: none` global n'était jamais surchargé : les
         * barres restaient donc invisibles et les tableaux paraissaient tronqués.
         * On garde ici une barre discrète, surchargeable par les vues.
         */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.5);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: rgba(148, 163, 184, 0.8);
        }

        /* Le body garde un défilement sans barre visible (comportement d'origine). */
        body::-webkit-scrollbar {
            width: 0;
            height: 0;
        }

        /* Bouton principal (le select visible) */
        .bootstrap-select .dropdown-toggle {
            background-color: rgba(255, 255, 255, 0.85) !important;
            color: #000 !important;
            border: 1px solid #ced4da;
            border-radius: 6px;
            padding: 0.65rem 1rem;
            font-size: 0.9rem;
            min-height: 40px;
            box-shadow: none !important;
            transition: background-color 0.2s ease;
        }

        .bootstrap-select .dropdown-toggle:hover,
        .bootstrap-select .dropdown-toggle:focus {
            background-color: rgba(255, 255, 255, 0.95) !important;
            border-color: #adb5bd;
        }

        /* Menu déroulant */
        .bootstrap-select .dropdown-menu {
            font-size: 0.9rem;
            background-color: #ffffff;
            border-radius: 6px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        /* Options du menu */
        .bootstrap-select .dropdown-menu li a {
            padding: 12px 16px;
            color: #212529;
            transition: background-color 0.2s ease;
        }

        /* Option survolée */
        .bootstrap-select .dropdown-menu li a:hover {
            background-color: #f8f9fa;
            color: #000;
        }

        /* Option sélectionnée */
        .bootstrap-select .dropdown-menu li.active a {
            background-color: #007bff !important;
            color: #fff !important;
        }

        /* Amélioration du curseur */
        .bootstrap-select .dropdown-menu li a {
            cursor: pointer;
        }

        /* Forcer le bouton visible à s'adapter au contenu */
        .bootstrap-select[data-width="auto"] .dropdown-toggle {
            width: auto !important;
            min-width: 100px;
            white-space: nowrap;
        }

        /* CORRECTION GLOBALE DES CARTES (UNIQUEMENT POUR LE CONTENU ANCIEN) */
        .content-wrapper:not(.premium-mode) .bg-white,
        .content-wrapper:not(.premium-mode) .card,
        .content-wrapper:not(.premium-mode) [class*="bg-white"] {
            border-radius: 0.75rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12), 0 1px 2px rgba(0, 0, 0, 0.24);
            border: 1px solid #e5e7eb;
            overflow: hidden;
            transition: all 0.3s ease;
            background: white;
        }

        .amount-font {
            font-family: 'Inter', monospace;
            font-weight: 800;
            letter-spacing: -0.5px;
            white-space: nowrap;
        }

        /* Typography spacing (non-premium only) */
        .content-wrapper:not(.premium-mode) h3 {
            font-size: 2rem;
            font-weight: 700;
            line-height: 1.2;
            margin: 0;
            color: #111827;
        }

        .content-wrapper:not(.premium-mode) h6 {
            font-size: 0.875rem;
            font-weight: 500;
            color: #6b7280;
            margin: 0 0 0.5rem 0;
        }

        /*
         * Couleurs de repli (si le build Vite/Tailwind n'est pas déployé).
         * Le `!important` a été retiré : il empêchait les variantes Tailwind
         * (hover:, focus:, md:...) et les couleurs sémantiques de Bootstrap de
         * s'appliquer. Ce bloc étant déclaré APRÈS Bootstrap et après la directive Vite,
         * il reste prioritaire à spécificité égale, sans bloquer les variantes.
         */
        .bg-blue-100 {
            background-color: #dbeafe;
        }

        .bg-purple-100 {
            background-color: #f3e8ff;
        }

        .bg-green-100 {
            background-color: #d1fae5;
        }

        .bg-orange-100 {
            background-color: #fed7aa;
        }

        .text-primary {
            color: #3b82f6;
        }

        .text-purple-600 {
            color: #9333ea;
        }

        .text-success {
            color: #10b981;
        }

        .text-orange-600 {
            color: #ea580c;
        }

        /* Stabilisation du layout */
        .layout-page,
        .content-wrapper {
            background: #f8f9fa;
            min-height: 100vh;
        }

        /* Skeleton loading placeholder color */
        .glass-card:empty {
            min-height: 200px;
            background: linear-gradient(90deg, #f0f0f0 25%, #f8f8f8 50%, #f0f0f0 75%);
            background-size: 200% 100%;
            animation: skeleton-loading 1.5s infinite;
        }

        @keyframes skeleton-loading {
            0% {
                background-position: 200% 0;
            }

            100% {
                background-position: -200% 0;
            }
        }
    </style>
</head>