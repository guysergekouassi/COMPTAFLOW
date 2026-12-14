@extends('superadmin.layout', [
    'titre' => 'Erreur <span class="text-gradient">' . e($erreur->reference) . '</span>',
])

@push('styles')
<style>
.erd-tete { display:flex; justify-content:space-between; gap:16px; align-items:flex-start; flex-wrap:wrap; }
.content-wrapper .erd-tete > * { width:auto !important; }
.erd-classe { font-size:12px; color:#64748b; font-family:ui-monospace,SFMono-Regular,Menlo,monospace; word-break:break-all; }
.erd-message { font-size:16px; font-weight:800; color:#991b1b; margin:6px 0 0; line-height:1.45; word-break:break-word; max-width:980px; }
.erd-actions { display:flex; gap:8px; flex-wrap:wrap; }
.content-wrapper .erd-actions > * { width:auto !important; }
.erd-actions form { margin:0; }
.erd-infos { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:0 26px; }
@media (max-width:900px){ .erd-infos { grid-template-columns:minmax(0,1fr); } }
.content-wrapper .erd-infos > * { width:auto !important; }
.erd-info { display:grid; grid-template-columns:150px minmax(0,1fr); gap:10px; padding:9px 0; border-bottom:1px solid #f1f5f9; font-size:13px; }
.content-wrapper .erd-info > * { width:auto !important; }
.erd-info span { color:#64748b; }
.erd-info b { color:#0f172a; font-weight:600; word-break:break-all; }
.erd-info code { font-size:12px; color:#1e3a8a; word-break:break-all; }
.erd-trace { margin:0; background:#0f172a; color:#e2e8f0; border-radius:12px; padding:16px 18px; font-size:12px; line-height:1.6; max-height:560px; overflow:auto; white-space:pre-wrap; word-break:break-all; }
</style>
@endpush

@section('contenu')
    <div>
        <a href="{{ route('superadmin.erreurs.index') }}" class="sa-lien"><i class="fa-solid fa-arrow-left me-1"></i>Retour au journal</a>
    </div>

    <div class="sa-carte">
        <div class="erd-tete">
            <div style="min-width:0;flex:1 1 520px">
                <div class="erd-classe">{{ $erreur->classe }}</div>
                <p class="erd-message">{{ $erreur->message }}</p>
                <div style="margin-top:10px;display:flex;gap:6px;flex-wrap:wrap">
                    @if($erreur->statut === \App\Models\ErreurConsignee::RESOLUE)
                        <span class="sa-badge vert"><i class="fa-solid fa-check"></i>Résolue le {{ $erreur->resolue_le?->format('d/m/Y H:i') }} · {{ $erreur->resolue_par }}</span>
                    @else
                        <span class="sa-badge rouge"><i class="fa-solid fa-circle-exclamation"></i>À traiter</span>
                    @endif
                    <span class="sa-badge bleu">{{ $erreur->occurrences }} occurrence(s)</span>
                </div>
            </div>
            <div class="erd-actions">
                @if($erreur->statut === \App\Models\ErreurConsignee::RESOLUE)
                    <form method="POST" action="{{ route('superadmin.erreurs.rouvrir', $erreur->id) }}">@csrf
                        <button type="submit" class="sa-btn vide"><i class="fa-solid fa-rotate-left"></i>Rouvrir</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('superadmin.erreurs.resoudre', $erreur->id) }}"
                          data-sa-confirmer="Marquer cette erreur résolue ?" data-sa-detail="Elle quitte la liste « À traiter » et reviendra si elle se reproduit." data-sa-bouton="Marquer résolue" data-sa-ton="normal">@csrf
                        <button type="submit" class="sa-btn"><i class="fa-solid fa-check"></i>Marquer résolue</button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <div class="sa-carte">
        <div class="sa-carte-tete"><div><h3>Contexte</h3><p>Celui de la dernière occurrence.</p></div></div>
        <div class="erd-infos">
            <div class="erd-info"><span>Référence</span><b>{{ $erreur->reference }}</b></div>
            <div class="erd-info"><span>Fichier</span><code>{{ $erreur->fichier }}:{{ $erreur->ligne }}</code></div>
            @if(($erreur->contexte['leve_dans'] ?? null) && $erreur->contexte['leve_dans'] !== $erreur->fichier . ':' . $erreur->ligne)
                <div class="erd-info"><span>Levée dans</span><code>{{ $erreur->contexte['leve_dans'] }}</code></div>
            @endif
            <div class="erd-info"><span>URL</span><b>{{ $erreur->url ?: '—' }}</b></div>
            <div class="erd-info"><span>Méthode</span><b>{{ $erreur->methode ?: '—' }}</b></div>
            <div class="erd-info"><span>Utilisateur</span><b>{{ $erreur->contexte['utilisateur'] ?? 'Non connecté' }}</b></div>
            <div class="erd-info"><span>Entreprise</span><b>{{ $erreur->contexte['entreprise'] ?? ($erreur->entreprise->company_name ?? '—') }}</b></div>
            <div class="erd-info"><span>Adresse IP</span><b>{{ $erreur->contexte['ip'] ?? '—' }}</b></div>
            <div class="erd-info"><span>Première fois</span><b>{{ $erreur->premiere_occurrence_le?->format('d/m/Y à H:i:s') }}</b></div>
            <div class="erd-info"><span>Dernière fois</span><b>{{ $erreur->derniere_occurrence_le?->format('d/m/Y à H:i:s') }}</b></div>
            <div class="erd-info"><span>Dernier courriel</span><b>{{ $erreur->derniere_alerte_le?->format('d/m/Y à H:i') ?? 'Aucun' }}</b></div>
        </div>
    </div>

    <div class="sa-carte">
        <div class="sa-carte-tete"><div><h3>Trace</h3><p>Pile d'appels de la dernière occurrence (chemins relatifs au projet).</p></div></div>
        <pre class="erd-trace">{{ $erreur->trace ?: 'Aucune trace enregistrée.' }}</pre>
    </div>
@endsection
