<!DOCTYPE html>
<html lang="fr" class="light-style layout-menu-fixed">

<head>
    <meta charset="utf-8" />
    <meta name="viewport"
        content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
    <title>Flow Compta - Choisissez votre pack</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap"
        rel="stylesheet" />

    <!-- Icons -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/fonts/boxicons.css') }}" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Core CSS -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/core.css') }}" class="template-customizer-core-css" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/theme-default.css') }}"
        class="template-customizer-theme-css" />
    <link rel="stylesheet" href="{{ asset('assets/css/demo.css') }}" />

    <style>
        body {
            background-color: #f8fafc;
            font-family: "Public Sans", sans-serif;
            position: relative;
            overflow-x: hidden;
        }

        /* Blobs */
        .bg-blob {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.2;
            z-index: -1;
        }

        .blob-1 {
            width: 400px;
            height: 400px;
            background: #696cff;
            top: -10%;
            left: -5%;
        }

        .blob-2 {
            width: 350px;
            height: 350px;
            background: #e83e8c;
            bottom: -10%;
            right: -5%;
        }

        .pricing-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(226, 232, 240, 0.8);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border-radius: 20px;
        }

        .pricing-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px -10px rgba(105, 108, 255, 0.2);
        }

        .pricing-card-premium {
            border: 2px solid #696cff;
            position: relative;
        }

        .popular-badge {
            position: absolute;
            top: 0;
            right: 0;
            background: linear-gradient(135deg, #696cff 0%, #e83e8c 100%);
            color: white;
            padding: 5px 15px;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            border-bottom-left-radius: 15px;
            border-top-right-radius: 18px;
        }

        .icon-box {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 20px;
        }

        .icon-standard {
            background-color: #f0f8ff;
            color: #696cff;
            border: 1px solid #e0eaff;
        }

        .icon-premium {
            background: linear-gradient(135deg, #696cff 0%, #8b5cf6 100%);
            color: white;
            box-shadow: 0 5px 15px rgba(105, 108, 255, 0.4);
        }

        .icon-cabinet {
            background: linear-gradient(135deg, #8b5cf6 0%, #d946ef 100%);
            color: white;
            box-shadow: 0 5px 15px rgba(139, 92, 246, 0.4);
        }

        .btn-cabinet {
            background: linear-gradient(135deg, #8b5cf6 0%, #6366f1 100%);
            border: none;
            color: white;
            transition: all 0.2s ease;
        }

        .btn-cabinet:hover {
            background: linear-gradient(135deg, #7c3aed 0%, #4f46e5 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(139, 92, 246, 0.3);
            transform: translateY(-1px);
        }

        .feature-list {
            list-style: none;
            padding: 0;
            margin: 0;
            flex-grow: 1;
        }

        .feature-list li {
            margin-bottom: 15px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            color: #566a7f;
            font-weight: 500;
        }

        .feature-list li i {
            margin-top: 4px;
        }

        .price-text {
            font-size: 2.5rem;
            font-weight: 900;
            color: #32475c;
            border-bottom: 1px solid #ebeef0;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
    
:root{--cf-blue:#2458dc;--cf-navy:#101d3a}body{background:radial-gradient(circle at 12% 4%,#e4edff 0,transparent 34%),linear-gradient(180deg,#f7f9fd,#f1f5fb);color:#17233d}
.pricing-card{border-radius:24px!important;border:1px solid #e3eaf4!important;box-shadow:0 22px 55px rgba(18,39,79,.07)!important;padding-top:42px!important}.pricing-card:hover{transform:translateY(-7px);box-shadow:0 28px 65px rgba(36,88,220,.14)!important}.pricing-card-premium{border:2px solid #2458dc!important}.popular-badge{background:#2458dc!important;border-radius:0 20px 0 16px!important}.text-primary{color:#2458dc!important}.btn-primary{background:#2458dc!important;border-color:#2458dc!important}
.cf-pricing-brand{display:flex;align-items:center;justify-content:center;gap:12px;margin:0 auto 28px;font-weight:800;font-size:21px;color:#101d3a}.cf-pricing-brand img{width:54px;height:54px;object-fit:contain}@media(max-width:600px){.pricing-card{padding:28px 22px!important}.cf-pricing-brand{margin-bottom:18px}}
.lp-essai{display:inline-flex;align-items:center;gap:8px;background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;border-radius:999px;padding:6px 14px;font-weight:700;font-size:14px;margin-bottom:14px}
.lp-offres{display:grid;gap:10px}.lp-offre{border:1px solid #e3eaf4;border-radius:14px;padding:12px 14px;background:#f8faff}.lp-offre-nom{font-weight:800;color:#101d3a}.lp-offre-prix{font-size:1.35rem;font-weight:900;color:#2458dc}.lp-offre-prix small{font-size:.8rem;color:#64748b;font-weight:700;margin-left:2px}.lp-offre-annuel{font-size:.85rem;color:#475569;font-weight:600}.lp-offre-desc{font-size:.82rem;color:#64748b;margin-top:4px}
</style>
    @include('components.echelle_affichage', ['echelle' => 0.8])
</head>

<body class="d-flex align-items-center justify-content-center min-vh-100 py-5">

    <div class="bg-blob blob-1"></div>
    <div class="bg-blob blob-2"></div>

    <div class="container" style="max-width: 1200px;">
        <a class="cf-pricing-brand" href="{{ route('landing.index') }}"><img src="data:image/png;base64,{{ trim(file_get_contents(public_path('assets/img/comptaflow-logo.png.b64'))) }}" alt="Logo COMPTAFLOW"><span>COMPTAFLOW</span></a>

        <div class="text-center mb-5">
            @isset($inscriptionGoogle)
                {{-- Inscription par Google : étape 2 sur 2, après le nom de l'entreprise. --}}
                <a href="{{ route('inscription.google.entreprise') }}" class="btn btn-label-secondary btn-sm mb-4 rounded-pill">
                    <i class="fa-solid fa-arrow-left me-2"></i> Modifier le nom
                </a>
                <div class="text-uppercase fw-bold small text-primary mb-2" style="letter-spacing:.08em;">Étape 2 sur 2</div>
                <h1 class="display-6 fw-bolder text-dark mb-3">Choisissez le pack de <span class="text-primary">{{ $inscriptionGoogle['entreprise'] }}</span></h1>
                <p class="lead text-muted mx-auto" style="max-width: 600px;">Votre demande sera envoyée à notre équipe pour validation dès que vous aurez choisi.</p>
                <div class="lp-essai"><i class="fa-solid fa-gift"></i> Essai gratuit de 7 jours dès la validation, sans engagement</div>
            @else
            <a href="{{ route('landing.index') }}" class="btn btn-label-secondary btn-sm mb-4 rounded-pill">
                <i class="fa-solid fa-arrow-left me-2"></i> Retour à l'accueil
            </a>
            <h1 class="display-5 fw-bolder text-dark mb-3">Une solution, <span class="text-primary">trois profils.</span>
            </h1>
            <p class="lead text-muted mx-auto" style="max-width: 600px;">Choisissez le pack qui correspond parfaitement
                à la nature de votre activité.</p>
            <div class="lp-essai"><i class="fa-solid fa-gift"></i> Essai gratuit de 7 jours à l'inscription, sans engagement</div>
            @endisset
        </div>

        <div class="row g-4 px-3 px-md-0 justify-content-center">

            <!-- Pack Entreprise (Premium/Recommended) -->
            <div class="col-lg-5 col-md-6 d-flex">
                <div class="pricing-card pricing-card-premium p-4 p-md-5 w-100 d-flex flex-column">
                    <div class="popular-badge">Recommandé</div>

                    <div class="icon-box icon-premium">
                        <i class="fa-solid fa-building"></i>
                    </div>

                    <h2 class="h3 fw-bold text-dark mb-2">Pack Entreprise</h2>
                    <p class="text-muted mb-4 small">Pour une entreprise qui tient sa propre comptabilité : un dossier
                        unique, tous les outils comptables.</p>

                    <div class="price-text text-primary">Une comptabilité</div>

                    @include('landing.partials.offres', ['liste' => ($offres ?? collect())->get('entreprise', collect())])

                    <ul class="feature-list mb-5">
                        <li><i class="fa-solid fa-check text-primary"></i> Une seule comptabilité, la vôtre</li>
                        <li><i class="fa-solid fa-check text-primary"></i> Saisie, lettrage, états financiers et liasse</li>
                        <li><i class="fa-solid fa-check text-primary"></i> Collaborateurs de votre entreprise</li>
                        <li><i class="fa-solid fa-check text-primary"></i> Automatisation IA, édition et reporting</li>
                        <li><i class="fa-solid fa-arrow-up text-primary"></i> Évolutif vers le Pack Cabinet à tout moment</li>
                    </ul>

                    @isset($inscriptionGoogle)
                        <form method="POST" action="{{ route('inscription.google.pack.choisir') }}" class="mt-auto">
                            @csrf
                            <input type="hidden" name="pack" value="entreprise">
                            <button type="submit" class="btn btn-primary btn-lg rounded-pill w-100 shadow-sm">
                                Choisir le Pack Entreprise <i class="fa-solid fa-arrow-right ms-2 opacity-75"></i>
                            </button>
                        </form>
                    @else
                    <a href="{{ route('landing.register_form', 'entreprise') }}"
                        class="btn btn-primary btn-lg rounded-pill w-100 mt-auto shadow-sm">
                        S'inscrire comme Entreprise <i class="fa-solid fa-arrow-right ms-2 opacity-75"></i>
                    </a>
                    @endisset
                </div>
            </div>

            <!-- Espace Cabinet Comptable (Cabinet) -->
            <div class="col-lg-5 col-md-6 d-flex">
                <div class="pricing-card p-4 p-md-5 w-100 d-flex flex-column">
                    <div class="icon-box icon-cabinet">
                        <i class="fa-solid fa-briefcase"></i>
                    </div>

                    <h2 class="h3 fw-bold text-dark mb-2">Pack Cabinet</h2>
                    <p class="text-muted mb-4 small">Pour un cabinet ou un comptable indépendant : un espace centralisé pour gérer autant de comptabilités que nécessaire.</p>

                    <div class="price-text text-violet" style="color: #8b5cf6;">Multi-dossiers</div>

                    @include('landing.partials.offres', ['liste' => ($offres ?? collect())->get('cabinet', collect())])

                    <ul class="feature-list mb-5">
                        <li><i class="fa-solid fa-check text-violet" style="color: #8b5cf6;"></i> Création de compte cabinet immédiate</li>
                        <li><i class="fa-solid fa-check text-violet" style="color: #8b5cf6;"></i> Ajout illimité d'entreprises ultérieurement</li>
                        <li><i class="fa-solid fa-check text-violet" style="color: #8b5cf6;"></i> Gestion centralisée multi-sociétés</li>
                        <li><i class="fa-solid fa-check text-violet" style="color: #8b5cf6;"></i> Outils collaboratifs et de messagerie</li>
                    </ul>

                    @isset($inscriptionGoogle)
                        <form method="POST" action="{{ route('inscription.google.pack.choisir') }}" class="mt-auto">
                            @csrf
                            <input type="hidden" name="pack" value="cabinet">
                            <button type="submit" class="btn btn-cabinet btn-lg rounded-pill w-100 shadow-sm">
                                Choisir le Pack Cabinet <i class="fa-solid fa-arrow-right ms-2 opacity-75"></i>
                            </button>
                        </form>
                    @else
                    <a href="{{ route('landing.register_form', 'cabinet') }}"
                        class="btn btn-cabinet btn-lg rounded-pill w-100 mt-auto shadow-sm">
                        Créer mon Espace <i class="fa-solid fa-arrow-right ms-2 opacity-75"></i>
                    </a>
                    @endisset
                </div>
            </div>

        </div>
    </div>

</body>

</html>