{{--
    Gabarit des pages « Mot de passe oublié » : même identité que la page de
    connexion (login.blade.php) — panneau bleu à gauche, formulaire sur fond
    quadrillé à droite, logo et couleurs de ComptaFlow.
--}}
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="robots" content="noindex" />
    <meta name="referrer" content="no-referrer" />
    <title>Comptaflow | @yield('titre')</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/favicon/favicon.ico') }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/boxicons/2.1.4/css/boxicons.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" />
    <style>
        body{font-family:'Plus Jakarta Sans',sans-serif;background:#f5f8fd;color:#1e293b;min-height:var(--vh100,100vh);margin:0;display:flex}
        .mdp-split{display:flex;width:100%;min-height:var(--vh100,100vh)}
        .mdp-gauche{width:50.5%;display:flex;flex-direction:column;justify-content:space-between;padding:48px clamp(28px,4vw,64px);color:#fff;position:relative;overflow:hidden;background:linear-gradient(145deg,#10459f 0%,#092e73 48%,#03183f 100%)}
        .mdp-gauche:before{content:'';position:absolute;width:340px;height:340px;top:16%;left:22%;border-radius:50%;background:rgba(55,128,255,.28);filter:blur(95px)}
        .mdp-gauche:after{content:'';position:absolute;width:340px;height:340px;bottom:4%;right:2%;border-radius:50%;background:rgba(0,8,35,.32);filter:blur(90px)}
        .mdp-hero{position:relative;z-index:3;max-width:590px}
        .mdp-kicker{display:inline-flex;align-items:center;gap:8px;color:#cfe0ff;font-size:.72rem;font-weight:800;letter-spacing:.14em;margin-bottom:18px}
        .mdp-hero h1{font-family:'Outfit',sans-serif;font-weight:800;font-size:clamp(2.1rem,3.3vw,3.15rem);line-height:1.08;letter-spacing:-1.4px;margin:0;color:#fff}
        .mdp-hero h1 em{font-style:italic}
        .mdp-hero p{font-size:.95rem;color:#d5e3ff;max-width:490px;margin-top:12px;line-height:1.6}
        .mdp-scene{position:relative;z-index:2;width:100%;max-width:560px;margin:0 auto;display:flex;justify-content:center}
        .mdp-scene svg{display:block;width:min(100%,520px);height:auto;filter:drop-shadow(0 20px 22px rgba(0,8,35,.2))}
        .mdp-pied{position:relative;z-index:3}
        .mdp-pied h2{font-family:'Outfit',sans-serif;font-size:1.7rem;font-weight:800;margin:0 0 4px;color:#fff}
        .mdp-pied p{margin:0;color:#d5e3ff;font-size:.92rem}
        .mdp-droite{width:49.5%;display:flex;justify-content:center;align-items:center;padding:44px clamp(24px,4vw,68px);background-color:#f5f8fd;background-image:linear-gradient(rgba(28,79,156,.055) 1px,transparent 1px),linear-gradient(90deg,rgba(28,79,156,.055) 1px,transparent 1px);background-size:40px 40px}
        .mdp-contenu{width:100%;max-width:480px;margin:auto}
        .mdp-marque{display:flex;align-items:center;justify-content:center;gap:11px;margin:0 auto 22px;color:#0a347d;text-decoration:none;font-family:'Outfit',sans-serif;font-size:1.05rem;font-weight:800;letter-spacing:.01em}
        .mdp-marque img{width:48px;height:48px;object-fit:contain;display:block}
        .mdp-marque:hover{color:#1554c8}
        .mdp-retour{display:inline-flex;align-items:center;gap:9px;padding:9px 14px;border-radius:10px;border:1px solid #d6e1f2;background:rgba(255,255,255,.82);color:#24436f;font-size:.82rem;font-weight:700;text-decoration:none;box-shadow:0 3px 10px rgba(18,47,92,.05);transition:all .2s ease;margin-bottom:22px}
        .mdp-retour i{font-size:1.05rem}
        .mdp-retour:hover{background:#fff;border-color:#9eb8e6;color:#1554c8;transform:translateX(-2px)}
        .mdp-icone{width:52px;height:52px;border-radius:14px;display:flex;align-items:center;justify-content:center;background:#e6eeff;color:#1554c8;font-size:1.6rem;margin-bottom:16px;border:1px solid #d6e1f2}
        .mdp-icone.rouge{background:#fdecec;color:#b42318;border-color:#f5c2c0}
        .mdp-titre{font-family:'Outfit',sans-serif;font-size:clamp(1.8rem,2.5vw,2.15rem);font-weight:800;color:#0b3478;margin-bottom:.45rem;letter-spacing:-.5px}
        .mdp-sous-titre{font-size:.9rem;color:#62748f;margin-bottom:1.6rem;line-height:1.55}
        .form-label{font-size:.85rem;font-weight:600;color:#263d62;margin-bottom:.5rem}
        .form-control{border:1.5px solid #bdcce2;border-radius:10px;padding:10px 14px;font-size:.9rem;color:#1e293b;background:rgba(255,255,255,.82);min-height:46px;transition:all .2s ease}
        .form-control:focus{background:#fff;border-color:#1554c8;box-shadow:0 0 0 4px rgba(36,88,220,.1)}
        .form-control[readonly]{background:#eef3fb;color:#40577a}
        .mdp-champ-mdp .form-control{border-right:none}
        .mdp-champ-mdp .input-group-text{background:rgba(255,255,255,.82);border:1.5px solid #bdcce2;border-left:none;color:#64748b;border-radius:0 10px 10px 0}
        .mdp-bouton{background:linear-gradient(100deg,#1554c8,#071f4d);color:#fff;border:none;border-radius:10px;padding:12px;min-height:48px;font-family:'Outfit',sans-serif;font-size:.95rem;font-weight:700;width:100%;box-shadow:0 7px 18px rgba(21,84,200,.18);transition:all .2s ease;display:inline-flex;align-items:center;justify-content:center;gap:8px;text-decoration:none}
        .mdp-bouton:hover{background:linear-gradient(100deg,#0d45ad,#06183e);color:#fff;transform:translateY(-1px)}
        .mdp-bouton:disabled{opacity:.6;transform:none}
        .mdp-alerte{display:flex;gap:10px;align-items:flex-start;border-radius:12px;padding:12px 14px;font-size:.86rem;line-height:1.5;margin-bottom:1.25rem}
        .mdp-alerte i{font-size:1.2rem;flex-shrink:0;margin-top:1px}
        .mdp-alerte.succes{background:#ecfdf3;border:1px solid #abefc6;color:#067647}
        .mdp-alerte.erreur{background:#fef3f2;border:1px solid #fecdca;color:#b42318}
        .mdp-alerte.info{background:#eef4ff;border:1px solid #d6e1f2;color:#24436f}
        .mdp-erreur{color:#b42318;font-size:.78rem;margin-top:.35rem}
        .mdp-regles{list-style:none;padding:0;margin:.6rem 0 0;display:flex;flex-wrap:wrap;gap:6px 14px;font-size:.78rem;color:#71819a}
        .mdp-regles li{display:flex;align-items:center;gap:5px}
        .mdp-regles li.ok{color:#067647}
        .mdp-regles li i{font-size:1rem}
        .mdp-bas{font-size:.85rem;color:#64748b;text-align:center;margin-top:1.4rem}
        .mdp-bas a{color:#1554c8;font-weight:600;text-decoration:none}
        .mdp-bas a:hover{text-decoration:underline}
        @media(max-width:991px){.mdp-gauche{width:42%;padding:34px 26px}.mdp-droite{width:58%;padding:32px 26px}.mdp-hero h1{font-size:2.1rem}.mdp-pied h2{font-size:1.35rem}}
        @media(max-width:700px){.mdp-split{flex-direction:column}.mdp-gauche{width:100%;padding:28px 22px;gap:18px}.mdp-scene{display:none}.mdp-hero h1{font-size:1.75rem}.mdp-pied{display:none}.mdp-droite{width:100%;padding:28px 18px 36px}.mdp-marque img{width:42px;height:42px}}
    </style>
    @include('components.echelle_affichage', ['echelle' => 0.8])
</head>
<body>
<div class="mdp-split">
    <div class="mdp-gauche">
        <div class="mdp-hero">
            <span class="mdp-kicker"><i class="bx bx-lock-alt"></i> ACCÈS SÉCURISÉ</span>
            <h1>Retrouvez l'accès<br>à votre espace<br><em>en toute sécurité</em></h1>
            <p>Un lien personnel, valable 60 minutes et utilisable une seule fois, vous permet de choisir un nouveau mot de passe.</p>
        </div>
        <div class="mdp-scene" aria-hidden="true">
                    <svg viewBox="0 0 640 470" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <defs>
                            <linearGradient id="cf-tile-front" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#4c91ff"/><stop offset=".48" stop-color="#1760d8"/><stop offset="1" stop-color="#07317e"/></linearGradient>
                            <linearGradient id="cf-tile-side" x1="0" y1="0" x2="0" y2="1"><stop stop-color="#164caa"/><stop offset="1" stop-color="#061e51"/></linearGradient>
                            <linearGradient id="cf-tile-back" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#367ce7"/><stop offset="1" stop-color="#092d70"/></linearGradient>
                            <linearGradient id="cf-white" x1="0" y1="0" x2="0" y2="1"><stop stop-color="#fff"/><stop offset="1" stop-color="#dbe9ff"/></linearGradient>
                            <filter id="cf-shadow" x="-40%" y="-40%" width="180%" height="190%"><feGaussianBlur stdDeviation="15"/></filter>
                            <filter id="cf-glow" x="-30%" y="-30%" width="160%" height="160%"><feGaussianBlur stdDeviation="5"/></filter>
                        </defs>
                        <ellipse cx="330" cy="398" rx="235" ry="34" fill="#001b4b" opacity=".45" filter="url(#cf-shadow)"/>
                        <g transform="translate(48 186) rotate(-13 128 120)">
                            <rect x="0" y="17" width="250" height="225" rx="42" fill="#041b49" opacity=".55"/>
                            <rect x="0" y="0" width="250" height="225" rx="42" fill="url(#cf-tile-back)" stroke="#6aa8ff" stroke-opacity=".45" stroke-width="3"/>
                            <g transform="translate(54 66)" fill="url(#cf-white)">
                                <rect width="34" height="34" rx="9"/><rect x="47" width="34" height="34" rx="9"/><rect x="94" width="34" height="34" rx="9"/>
                                <rect y="48" width="34" height="34" rx="9"/><rect x="47" y="48" width="34" height="34" rx="9" fill="#ffbd16"/><rect x="94" y="48" width="34" height="34" rx="9"/>
                            </g>
                        </g>
                        <g transform="translate(208 45) rotate(-12 190 190)">
                            <rect x="0" y="26" width="386" height="386" rx="68" fill="#041b49" opacity=".62"/>
                            <rect x="0" y="0" width="386" height="386" rx="68" fill="url(#cf-tile-front)" stroke="#8fc0ff" stroke-opacity=".72" stroke-width="4"/>
                            <path d="M27 24 Q190 -5 350 24" fill="none" stroke="#fff" stroke-opacity=".25" stroke-width="5"/>
                            <g transform="translate(66 76)" fill="none" stroke="url(#cf-white)" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M182 23a119 119 0 1 0 0 210" stroke-width="31"/>
                                <path d="M193 44a93 93 0 1 0 0 168" stroke="#1760d8" stroke-width="13"/>
                                <path d="M126 82v103m52-103v103" stroke-width="29"/>
                                <path d="M235 81q35 44 0 88M259 57q55 67 0 136M282 34q76 91 0 182" stroke-width="16"/>
                            </g>
                            <path d="M40 340 Q190 382 343 335" fill="none" stroke="#001d57" stroke-opacity=".5" stroke-width="7"/>
                        </g>
                    </svg>
        </div>
        <div class="mdp-pied">
            <h2>Vos chiffres, en perspective.</h2>
            <p>Une vision claire pour décider et avancer.</p>
        </div>
    </div>
    <div class="mdp-droite">
        <div class="mdp-contenu">
            <a class="mdp-marque" href="{{ route('landing.index') }}">
                <img src="data:image/png;base64,{{ trim(file_get_contents(public_path('assets/img/comptaflow-logo.png.b64'))) }}" alt="Logo officiel COMPTAFLOW">
                <span>COMPTAFLOW</span>
            </a>
            <a href="{{ route('login') }}" class="mdp-retour"><i class="bx bx-arrow-back"></i><span>Retour à la connexion</span></a>
            @yield('contenu')
        </div>
    </div>
</div>
@stack('scripts')
</body>
</html>
