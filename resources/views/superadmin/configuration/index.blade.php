@extends('superadmin.layout', [
    'titre' => 'Configuration <span class="text-gradient">système</span>',
])

@section('contenu')
    <nav class="sa-onglets" aria-label="Sections">
        <a href="{{ route('superadmin.configuration', ['onglet' => 'pages']) }}" class="{{ $onglet === 'pages' ? 'on' : '' }}"><i class="fa-solid fa-eye-slash"></i>Visibilité des pages</a>
        <a href="{{ route('superadmin.configuration', ['onglet' => 'ia']) }}" class="{{ $onglet === 'ia' ? 'on' : '' }}"><i class="fa-solid fa-microchip"></i>Intelligence artificielle</a>
    </nav>

    @if($onglet === 'ia')
        @include('superadmin.configuration._ia')
    @else
        @include('superadmin.configuration._pages')
    @endif
@endsection
