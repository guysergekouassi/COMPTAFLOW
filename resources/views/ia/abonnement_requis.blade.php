<!DOCTYPE html>
<html lang="fr" class="layout-menu-fixed layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">

@include('components.head')

<style>
    body, .layout-page { background: #f5f7fb !important; }
    .iab-wrap { display:flex; justify-content:center; padding: 40px 16px 60px; }
    .content-wrapper .iab-carte { width:100% !important; max-width:620px !important; background:#fff; border:1px solid #e5eaf2; border-radius:18px; padding:40px 36px; text-align:center; box-shadow:0 14px 40px -24px rgba(15,23,42,.35); }
    .content-wrapper .iab-carte .iab-icone { width:76px !important; max-width:76px !important; }
    .iab-icone { width:76px; height:76px; margin:0 auto 18px; border-radius:22px; display:grid; place-items:center; font-size:30px; color:#1e40af; background:linear-gradient(135deg,#e8effc,#dbe7ff); }
    .iab-carte h2 { font-size:22px; font-weight:800; color:#0f172a; margin:0 0 10px; }
    .iab-carte p { color:#475569; font-size:14.5px; line-height:1.6; margin:0 auto 22px; max-width:480px; }
    .iab-quota { background:#f8fafc; border:1px solid #e5eaf2; border-radius:12px; padding:12px 16px; margin:0 auto 22px; max-width:420px; font-size:13px; color:#334155; }
    .iab-barre { height:8px; border-radius:6px; background:#e2e8f0; overflow:hidden; margin-top:8px; }
    .iab-barre span { display:block; height:100%; background:#dc2626; border-radius:6px; }
    .content-wrapper .iab-actions { display:flex; flex-wrap:wrap; gap:10px; justify-content:center; }
    .content-wrapper .iab-actions > * { width:auto !important; }
    .iab-btn { display:inline-flex; align-items:center; gap:8px; padding:10px 18px; border-radius:10px; font-weight:700; font-size:13.5px; text-decoration:none; border:1px solid #1e40af; }
    .iab-btn.plein { background:#1e40af; color:#fff; }
    .iab-btn.plein:hover { background:#1e3a8a; color:#fff; }
    .iab-btn.vide { background:#fff; color:#1e40af; }
    .iab-btn.vide:hover { background:#eff4ff; }
    .iab-contacts { margin-top:22px; font-size:12.5px; color:#64748b; }
</style>

<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        @include('components.sidebar')
        <div class="layout-page">
            @include('components.header', ['page_title' => 'Intelligence <span class="text-gradient" style="background:linear-gradient(135deg,#1e40af,#1e3a8a);-webkit-background-clip:text;-webkit-text-fill-color:transparent;">artificielle</span>'])

            <div class="content-wrapper">
                <div class="iab-wrap">
                    <div class="iab-carte">
                        @if(($code ?? 'ia_inactive') === 'ia_quota')
                            <div class="iab-icone"><i class="fa-solid fa-gauge-high"></i></div>
                            <h2>Quota mensuel atteint</h2>
                            <p>{{ $message }}</p>
                            @if(!empty($quota))
                                <div class="iab-quota">
                                    {{ $quota['libelle'] }} : {{ number_format($quota['consomme'], 0, ',', ' ') }} / {{ number_format($quota['limite'], 0, ',', ' ') }}
                                    <div class="iab-barre"><span style="width: {{ $quota['pourcentage'] }}%"></span></div>
                                </div>
                            @endif
                        @else
                            <div class="iab-icone"><i class="fa-solid fa-lock"></i></div>
                            <h2>Abonnement supérieur requis</h2>
                            <p>Les fonctionnalités d'intelligence artificielle (scan de factures, scan par lot, analyse comptable et assistant IA) ne sont pas incluses dans l'abonnement de votre entreprise.<br><strong>Contactez l'assistance DC-KNOWING</strong> pour les activer.</p>
                        @endif
                        <div class="iab-actions">
                            <a class="iab-btn plein" href="mailto:it.dcknowing@gmail.com?subject=Activation%20de%20l%27IA%20ComptaFlow"><i class="fa-solid fa-envelope"></i> Écrire à l'assistance</a>
                            <a class="iab-btn vide" href="https://wa.me/2250767131993" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a>
                            <a class="iab-btn vide" href="{{ url('/dashboard') }}"><i class="fa-solid fa-arrow-left"></i> Retour</a>
                        </div>
                        <div class="iab-contacts">Assistance DC-KNOWING · 07 67 13 19 93 · it.dcknowing@gmail.com</div>
                    </div>
                </div>
            </div>
            @include('components.footer')
        </div>
    </div>
</div>
</body>
</html>
