@extends('superadmin.layout', [
    'titre' => 'Configuration <span class="text-gradient">système</span>',
])

@section('contenu')
    <nav class="sa-onglets" aria-label="Sections">
        <a href="{{ route('superadmin.configuration', ['onglet' => 'pages']) }}" class="{{ $onglet === 'pages' ? 'on' : '' }}"><i class="fa-solid fa-eye-slash"></i>Visibilité des pages</a>
        <a href="{{ route('superadmin.configuration', ['onglet' => 'ia']) }}" class="{{ $onglet === 'ia' ? 'on' : '' }}"><i class="fa-solid fa-microchip"></i>Intelligence artificielle</a>
    </nav>

    @if($onglet === 'ia' && !empty($iaBaseAMettreAJour))
        <div class="sa-carte" style="padding:22px 24px;">
            <h3 style="margin:0 0 6px;font-size:18px;font-weight:800;color:#123875;"><i class="fa-solid fa-database me-2"></i>Mise à jour de la base requise</h3>
            <p style="margin:0;color:#64748b;">La configuration de l'intelligence artificielle par entreprise s'appuie sur des tables qui ne sont pas encore créées sur ce serveur. Lancez <code>php artisan migrate</code> pour l'activer. En attendant, l'IA reste désactivée pour toutes les entreprises.</p>
        </div>
    @elseif($onglet === 'ia')
        @include('superadmin.configuration._ia')
    @else
        @include('superadmin.configuration._pages')
    @endif
@endsection
