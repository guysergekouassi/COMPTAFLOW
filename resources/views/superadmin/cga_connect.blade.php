<!doctype html>
<html lang="fr" class="layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">
@include('components.head')
<style>
    .cga-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 18px; padding: 1.5rem; box-shadow: 0 4px 14px rgba(15, 23, 42, .04); }
    .cga-statut { display: inline-flex; align-items: center; gap: .4rem; padding: .35rem .8rem; border-radius: 999px; font-weight: 700; font-size: .8rem; }
    .cga-on { background: #dcfce7; color: #166534; } .cga-off { background: #fee2e2; color: #991b1b; } .cga-vide { background: #f1f5f9; color: #475569; }
    .cga-code { font-family: monospace; font-size: .8rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: .5rem .7rem; word-break: break-all; }
    .cga-cle { font-family: monospace; font-size: .95rem; background: #fffbeb; border: 2px dashed #f59e0b; border-radius: 10px; padding: .8rem; word-break: break-all; }
    .cga-table td, .cga-table th { font-size: .8rem; padding: .45rem .6rem; }
</style>
<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        @include('components.sidebar')
        <div class="layout-page">
            @include('components.header', ['page_title' => 'CGA <span class="text-gradient">Connect</span>'])
            <div class="content-wrapper">
                <div class="container-xxl flex-grow-1 container-p-y">

                    @foreach (['success' => 'success', 'error' => 'danger'] as $cle => $classe)
                        @if (session($cle))<div class="alert alert-{{ $classe }}">{{ session($cle) }}</div>@endif
                    @endforeach

                    @unless ($disponible)
                        <div class="alert alert-warning">Les tables CGA Connect n'existent pas encore : lancez <code>php artisan migrate --force</code> sur le serveur.</div>
                    @endunless

                    <div class="row g-4">
                        {{-- État et commandes --}}
                        <div class="col-lg-6">
                            <div class="cga-card h-100">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h5 class="mb-0 fw-bold">État de la liaison</h5>
                                    @if (!$etat || !$etat->cle_hash)
                                        <span class="cga-statut cga-vide"><i class="fa-solid fa-circle-minus"></i> Non configurée</span>
                                    @elseif ($etat->actif)
                                        <span class="cga-statut cga-on"><i class="fa-solid fa-circle-check"></i> Active</span>
                                    @else
                                        <span class="cga-statut cga-off"><i class="fa-solid fa-circle-xmark"></i> Retirée</span>
                                    @endif
                                </div>
                                <table class="table table-sm mb-3">
                                    <tr><td class="text-muted">Clé</td><td>{{ $etat && $etat->cle_hash ? '…' . $etat->cle_fin : '—' }}</td></tr>
                                    <tr><td class="text-muted">Activée le</td><td>{{ $etat && $etat->activee_le ? \Carbon\Carbon::parse($etat->activee_le)->format('d/m/Y H:i') : '—' }}</td></tr>
                                    <tr><td class="text-muted">Retirée le</td><td>{{ $etat && $etat->retiree_le ? \Carbon\Carbon::parse($etat->retiree_le)->format('d/m/Y H:i') : '—' }}</td></tr>
                                    <tr><td class="text-muted">Dernière utilisation</td><td>{{ $etat && $etat->derniere_utilisation ? \Carbon\Carbon::parse($etat->derniere_utilisation)->format('d/m/Y H:i') : '—' }}</td></tr>
                                </table>

                                @if (session('cle_cga'))
                                    <p class="fw-bold mb-1">Clé à transmettre à CGA (affichée une seule fois) :</p>
                                    <div class="cga-cle mb-3" id="cleCga">{{ session('cle_cga') }}</div>
                                @endif

                                <div class="d-flex flex-wrap gap-2">
                                    <form method="POST" action="{{ route('superadmin.cga.cle') }}"
                                          onsubmit="return {{ $etat && $etat->cle_hash ? "confirm('Remplacer la clé ? CGA devra utiliser la nouvelle.')" : 'true' }}">
                                        @csrf
                                        <button class="btn btn-primary"><i class="fa-solid fa-key me-1"></i> {{ $etat && $etat->cle_hash ? 'Régénérer la clé' : 'Générer la clé' }}</button>
                                    </form>
                                    @if ($etat && $etat->cle_hash && $etat->actif)
                                        <form method="POST" action="{{ route('superadmin.cga.retirer') }}" onsubmit="return confirm('Retirer la liaison ? Plus aucune connexion par CGA.')">
                                            @csrf
                                            <button class="btn btn-danger"><i class="fa-solid fa-ban me-1"></i> Retirer</button>
                                        </form>
                                    @elseif ($etat && $etat->cle_hash)
                                        <form method="POST" action="{{ route('superadmin.cga.reactiver') }}">
                                            @csrf
                                            <button class="btn btn-success"><i class="fa-solid fa-rotate-right me-1"></i> Réactiver</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Test --}}
                        <div class="col-lg-6">
                            <div class="cga-card h-100">
                                <h5 class="fw-bold mb-3">Tester la connexion</h5>
                                <form method="POST" action="{{ route('superadmin.cga.tester') }}" class="mb-3">
                                    @csrf
                                    <label class="form-label small fw-bold">E-mail d'un utilisateur</label>
                                    <input type="email" name="email" class="form-control mb-2" value="{{ old('email') }}" placeholder="utilisateur@exemple.ci">
                                    <label class="form-label small fw-bold">Clé utilisée par CGA (facultatif)</label>
                                    <input type="password" name="cle" class="form-control mb-3" placeholder="cga_…" autocomplete="off">
                                    <button class="btn btn-outline-primary"><i class="fa-solid fa-vial me-1"></i> Lancer le test</button>
                                </form>
                                @if ($test = session('test_cga'))
                                    <ul class="list-unstyled mb-2">
                                        @foreach ($test['etapes'] as [$libelle, $ok, $info])
                                            <li class="mb-1">
                                                <i class="fa-solid {{ $ok ? 'fa-circle-check text-success' : 'fa-circle-xmark text-danger' }} me-1"></i>
                                                {{ $libelle }} @if ($info)<span class="text-muted small">— {{ $info }}</span>@endif
                                            </li>
                                        @endforeach
                                    </ul>
                                    @if ($test['lien'])
                                        <p class="small mb-1">Lien de connexion généré (ouvrez-le dans une fenêtre privée pour vérifier) :</p>
                                        <div class="cga-code">{{ $test['lien'] }}</div>
                                    @endif
                                @endif
                            </div>
                        </div>

                        {{-- Intégration --}}
                        <div class="col-12">
                            <div class="cga-card">
                                <h5 class="fw-bold mb-3">Intégration côté CGA</h5>
                                <ol class="small mb-3">
                                    <li>CGA demande un lien : <code>GET {{ $urlApi }}</code> avec l'en-tête <code>X-CGA-Key: &lt;clé&gt;</code> (ou <code>Authorization: Bearer &lt;clé&gt;</code>).</li>
                                    <li>Réponse : <code>{"url": "…", "expire_le": "…", "duree_minutes": {{ $duree }}}</code>.</li>
                                    <li>CGA redirige l'utilisateur vers <code>url</code> ({{ $urlWeb }}?expires=…&amp;signature=…) : sa session s'ouvre sans mot de passe.</li>
                                </ol>
                                <div class="cga-code">curl -H "X-CGA-Key: cga_…" {{ str_replace('{userId}', '42', $urlApi) }}</div>
                                <p class="small text-muted mt-2 mb-0">Refusés : comptes désactivés, entreprises bloquées, super administrateurs. Un lien expire après {{ $duree }} minutes ; une liaison retirée invalide aussi les liens déjà émis.</p>
                            </div>
                        </div>

                        {{-- Journal --}}
                        <div class="col-12">
                            <div class="cga-card">
                                <h5 class="fw-bold mb-3">Journal (50 derniers événements)</h5>
                                <div class="table-responsive">
                                    <table class="table cga-table">
                                        <thead><tr><th>Date</th><th>Événement</th><th>Utilisateur</th><th>Détail</th><th>IP</th></tr></thead>
                                        <tbody>
                                            @forelse ($journal as $ligne)
                                                <tr>
                                                    <td>{{ \Carbon\Carbon::parse($ligne->created_at)->format('d/m/Y H:i:s') }}</td>
                                                    <td><span class="badge {{ ['connexion' => 'bg-success', 'lien' => 'bg-primary', 'refus' => 'bg-danger', 'retrait' => 'bg-danger'][$ligne->evenement] ?? 'bg-secondary' }}">{{ $ligne->evenement }}</span></td>
                                                    <td>{{ $ligne->user_name ? $ligne->user_name . ' (' . $ligne->user_email . ')' : ($ligne->user_id ? '#' . $ligne->user_id : '—') }}</td>
                                                    <td>{{ $ligne->detail }}</td>
                                                    <td>{{ $ligne->ip }}</td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="5" class="text-muted text-center">Aucun événement.</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@include('components.footer')
</body>
</html>
