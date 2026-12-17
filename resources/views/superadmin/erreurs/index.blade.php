@extends('superadmin.layout', [
    'titre' => 'Erreurs <span class="text-gradient">& maintenance</span>',
])

@push('styles')
<style>
.er-maint { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1.15fr); gap:22px; align-items:start; }
@media (max-width:1100px){ .er-maint { grid-template-columns:minmax(0,1fr); } }
.content-wrapper .er-maint > * { width:auto !important; }
.er-etat { display:flex; align-items:center; gap:14px; }
.content-wrapper .er-etat > * { width:auto !important; }
.er-etat-ico { width:48px; height:48px; border-radius:14px; display:grid; place-items:center; font-size:20px; flex:0 0 48px; background:#ecfdf5; color:#059669; }
.er-etat-ico.off { background:#fef3c7; color:#b45309; }
.er-etat h4 { margin:0; font-size:16px; font-weight:800; color:#0f172a; }
.er-etat p { margin:2px 0 0; font-size:12.5px; color:#64748b; }
.er-maint textarea { width:100%; border:1px solid #dbe3ee; border-radius:12px; padding:10px 12px; font-size:13px; min-height:88px; resize:vertical; font-family:inherit; }
.er-maint label { display:block; font-size:10.5px; text-transform:uppercase; letter-spacing:.06em; font-weight:700; color:#64748b; margin-bottom:5px; }
.er-actions { display:flex; gap:8px; flex-wrap:wrap; margin-top:10px; }
.content-wrapper .er-actions > * { width:auto !important; }
.er-lien { display:flex; gap:8px; align-items:center; margin-top:14px; background:#f8fafc; border:1px dashed #bfd0ea; border-radius:12px; padding:10px 12px; }
.content-wrapper .er-lien > * { width:auto !important; }
.er-lien code { flex:1 1 auto; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:12.5px; color:#1e3a8a; background:transparent; }
.er-note { font-size:12px; color:#64748b; margin:8px 0 0; line-height:1.5; }
.er-mails { display:flex; gap:10px; align-items:center; flex-wrap:wrap; font-size:12.5px; color:#334155; }
.content-wrapper .er-mails > * { width:auto !important; }
.er-msg { max-width:460px; display:block; }
.er-msg b { display:block; font-weight:700; color:#0f172a; font-size:12.8px; }
.er-msg span { display:block; color:#64748b; font-size:12px; overflow:hidden; text-overflow:ellipsis; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; word-break:break-word; }
.er-ou { font-family:ui-monospace,SFMono-Regular,Menlo,monospace; font-size:11.5px; color:#334155; overflow-wrap:anywhere; min-width:240px; max-width:330px; }
.er-ou small { font-family:inherit; color:#94a3b8 !important; }
.er-nb { display:inline-block; min-width:34px; text-align:center; font-weight:800; border-radius:8px; padding:3px 8px; background:#eff6ff; color:#1e40af; }
.er-nb.fort { background:#fee2e2; color:#991b1b; }
.er-ligne-actions { display:flex; gap:6px; justify-content:flex-end; }
.content-wrapper .er-ligne-actions > * { width:auto !important; }
.er-ligne-actions form { margin:0; }
.er-purge { display:flex; gap:8px; flex-wrap:wrap; }
.content-wrapper .er-purge > * { width:auto !important; }
.er-purge form { margin:0; }
.er-pied { display:flex; justify-content:space-between; align-items:center; gap:10px; padding:12px 20px; border-top:1px solid #f1f5f9; flex-wrap:wrap; }
.content-wrapper .er-pied > * { width:auto !important; }
.er-pied nav { margin:0; }
</style>
@endpush

@section('contenu')
    {{-- ── Mode maintenance ─────────────────────────────────────────────── --}}
    <div class="sa-carte" id="maintenance">
        <div class="er-maint">
            <div>
                <div class="er-etat">
                    @if($maintenanceActive)
                        <span class="er-etat-ico off"><i class="fa-solid fa-person-digging"></i></span>
                        <div>
                            <h4>Le site est en maintenance</h4>
                            <p>
                                Les utilisateurs voient la page de maintenance.
                                @if($maintenance['depuis']) Depuis le {{ \Illuminate\Support\Carbon::parse($maintenance['depuis'])->timezone(config('app.timezone'))->format('d/m/Y à H:i') }}@endif
                                @if($maintenance['par']) · par {{ $maintenance['par'] }}@endif
                            </p>
                        </div>
                    @else
                        <span class="er-etat-ico"><i class="fa-solid fa-circle-check"></i></span>
                        <div>
                            <h4>Le site est en ligne</h4>
                            <p>Mettez-le en maintenance pendant une mise à jour : vous et votre équipe gardez l'accès.</p>
                        </div>
                    @endif
                </div>

                @if($maintenanceActive && $lienContournement)
                    <div class="er-lien">
                        <i class="fa-solid fa-key" style="color:#1e40af"></i>
                        <code id="erLien">{{ $lienContournement }}</code>
                        <button type="button" class="sa-btn petit vide" id="erCopier"><i class="fa-regular fa-copy"></i>Copier</button>
                    </div>
                    <p class="er-note">Lien de contournement pour l'équipe : ouvert une fois, il donne accès au site normal sur ce navigateur pendant 12 h. Ne le partagez qu'avec l'équipe.</p>
                @else
                    <p class="er-note">En maintenance, la page de connexion et cette page restent accessibles aux super admins : impossible de se bloquer dehors. En ligne de commande : <code>php artisan down</code> / <code>php artisan up</code>.</p>
                @endif
            </div>

            <div>
                <form method="POST" action="{{ route('superadmin.maintenance.activer') }}"
                      data-sa-confirmer="{{ $maintenanceActive ? 'Mettre à jour le message de maintenance ?' : 'Mettre le site en maintenance ?' }}"
                      data-sa-detail="{{ $maintenanceActive ? 'Le nouveau message s’affiche tout de suite sur la page de maintenance.' : 'Tous les utilisateurs verront la page de maintenance jusqu’à la remise en ligne. Vous gardez l’accès grâce au lien de contournement.' }}"
                      data-sa-bouton="{{ $maintenanceActive ? 'Mettre à jour' : 'Mettre en maintenance' }}"
                      @if($maintenanceActive) data-sa-ton="normal" @endif>
                    @csrf
                    <label for="erMessage">Message affiché aux utilisateurs</label>
                    <textarea id="erMessage" name="message" maxlength="600" placeholder="{{ \App\Support\ModeMaintenance::MESSAGE_PAR_DEFAUT }}">{{ old('message', $maintenance['personnalise'] ? $maintenance['message'] : '') }}</textarea>
                    <div class="er-actions">
                        @if($maintenanceActive)
                            <button type="submit" class="sa-btn vide"><i class="fa-solid fa-pen"></i>Mettre à jour le message</button>
                        @else
                            <button type="submit" class="sa-btn" style="background:#d97706;border-color:#d97706"><i class="fa-solid fa-power-off"></i>Mettre en maintenance</button>
                        @endif
                    </div>
                </form>
                @if($maintenanceActive)
                    <form method="POST" action="{{ route('superadmin.maintenance.desactiver') }}" style="margin-top:8px"
                          data-sa-confirmer="Remettre le site en ligne ?" data-sa-detail="Tous les utilisateurs retrouvent l’accès normal." data-sa-bouton="Remettre en ligne" data-sa-ton="normal">
                        @csrf
                        <button type="submit" class="sa-btn" style="background:#059669;border-color:#059669"><i class="fa-solid fa-plug-circle-check"></i>Remettre en ligne</button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    @if(!$disponible)
        <div class="sa-carte">
            <div class="sa-vide">
                <i class="fa-solid fa-database"></i>
                <strong>Journal des erreurs pas encore installé</strong>
                Lancez <code>php artisan migrate</code> sur le serveur pour créer la table du journal. Les alertes courriel fonctionnent déjà.
            </div>
        </div>
    @else
        {{-- ── Chiffres ───────────────────────────────────────────────────── --}}
        <div class="sa-kpis">
            <a class="sa-kpi sa-c-rouge" href="{{ route('superadmin.erreurs.index', ['statut' => 'a_traiter']) }}">
                <div class="sa-kpi-haut"><span class="sa-kpi-ico"><i class="fa-solid fa-bug"></i></span><span class="sa-kpi-lib">À traiter</span></div>
                <div class="sa-kpi-val">{{ $kpi['a_traiter'] }}</div>
                <div class="sa-kpi-bas">erreurs distinctes ouvertes</div>
            </a>
            <div class="sa-kpi sa-c-orange">
                <div class="sa-kpi-haut"><span class="sa-kpi-ico"><i class="fa-solid fa-clock-rotate-left"></i></span><span class="sa-kpi-lib">Vues ces 24 h</span></div>
                <div class="sa-kpi-val">{{ $kpi['occurrences_24h'] }}</div>
                <div class="sa-kpi-bas">erreurs survenues au moins une fois</div>
            </div>
            <div class="sa-kpi sa-c-violet">
                <div class="sa-kpi-haut"><span class="sa-kpi-ico"><i class="fa-solid fa-bolt"></i></span><span class="sa-kpi-lib">Nouvelles (7 j)</span></div>
                <div class="sa-kpi-val">{{ $kpi['nouvelles_7j'] }}</div>
                <div class="sa-kpi-bas">apparues cette semaine</div>
            </div>
            <a class="sa-kpi sa-c-vert" href="{{ route('superadmin.erreurs.index', ['statut' => 'resolue']) }}">
                <div class="sa-kpi-haut"><span class="sa-kpi-ico"><i class="fa-solid fa-circle-check"></i></span><span class="sa-kpi-lib">Résolues (7 j)</span></div>
                <div class="sa-kpi-val">{{ $kpi['resolues_7j'] }}</div>
                <div class="sa-kpi-bas">à la main ou par un correctif déployé</div>
            </a>
        </div>

        {{-- ── Journal ────────────────────────────────────────────────────── --}}
        <form method="GET" action="{{ route('superadmin.erreurs.index') }}" class="sa-filtres">
            <div>
                <label for="erStatut">Statut</label>
                <select id="erStatut" name="statut" onchange="this.form.submit()">
                    @foreach($statuts as $cle => $libelle)
                        <option value="{{ $cle }}" @selected($filtres['statut'] === $cle)>{{ $libelle }}</option>
                    @endforeach
                </select>
            </div>
            <div style="flex:1 1 260px">
                <label for="erQ">Recherche</label>
                <input id="erQ" type="search" name="q" value="{{ $filtres['q'] }}" placeholder="Message, classe, URL, fichier, référence…" style="width:100%">
            </div>
            <div>
                <label for="erDu">Du</label>
                <input id="erDu" type="date" name="du" value="{{ $filtres['du'] }}" style="min-width:150px">
            </div>
            <div>
                <label for="erAu">Au</label>
                <input id="erAu" type="date" name="au" value="{{ $filtres['au'] }}" style="min-width:150px">
            </div>
            <button type="submit" class="sa-btn"><i class="fa-solid fa-filter"></i>Filtrer</button>
            @if($filtres['q'] !== '' || $filtres['du'] || $filtres['au'] || $filtres['statut'] !== 'a_traiter')
                <a href="{{ route('superadmin.erreurs.index') }}" class="sa-btn gris">Réinitialiser</a>
            @endif
        </form>

        <div class="sa-carte flush">
            <div class="sa-carte-tete">
                <div>
                    <h3>Journal des erreurs serveur</h3>
                    <p>Une ligne par erreur (même endroit du code) ; chaque nouvelle occurrence l'incrémente. Une erreur résolue se rouvre si elle se reproduit.</p>
                </div>
            </div>
            @if($erreurs->isEmpty())
                <div class="sa-vide">
                    <i class="fa-solid fa-shield-heart"></i>
                    <strong>{{ $filtres['statut'] === 'a_traiter' ? 'Aucune erreur à traiter' : 'Aucune erreur' }}</strong>
                    {{ $filtres['q'] !== '' || $filtres['du'] || $filtres['au'] ? 'Aucun résultat pour ces filtres.' : 'Tout fonctionne : rien à signaler.' }}
                </div>
            @else
                <div class="sa-table-zone">
                    <table class="sa-table">
                        <thead>
                            <tr>
                                <th>Dernière fois</th>
                                <th>Erreur</th>
                                <th>Où</th>
                                <th>Utilisateur · entreprise</th>
                                <th class="d">Occurrences</th>
                                <th>Statut</th>
                                <th class="d">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($erreurs as $erreur)
                                <tr>
                                    <td style="white-space:nowrap">
                                        <span class="sa-nom">{{ $erreur->derniere_occurrence_le?->format('d/m/Y H:i') }}</span>
                                        <small>depuis le {{ $erreur->premiere_occurrence_le?->format('d/m/Y') }}</small>
                                    </td>
                                    <td>
                                        <a href="{{ route('superadmin.erreurs.show', $erreur->id) }}" class="er-msg" style="text-decoration:none">
                                            <b>{{ $erreur->classe_courte }} <span class="sa-badge" style="display:inline-flex;margin-left:4px">{{ $erreur->reference }}</span></b>
                                            <span title="{{ $erreur->message }}">{{ \Illuminate\Support\Str::limit($erreur->message, 220) }}</span>
                                        </a>
                                    </td>
                                    <td class="er-ou">
                                        {{ $erreur->fichier }}:{{ $erreur->ligne }}
                                        @if($erreur->url)<small title="{{ $erreur->url }}">{{ $erreur->methode }} {{ \Illuminate\Support\Str::limit(preg_replace('#^https?://[^/]+#', '', $erreur->url), 70) }}</small>@endif
                                    </td>
                                    <td>
                                        @if($erreur->utilisateur)
                                            <span class="sa-nom">{{ trim($erreur->utilisateur->name . ' ' . $erreur->utilisateur->last_name) }}</span>
                                        @else
                                            <span style="color:#94a3b8">{{ ($erreur->contexte['utilisateur'] ?? null) ? 'Compte supprimé' : 'Non connecté' }}</span>
                                        @endif
                                        <small>{{ $erreur->entreprise->company_name ?? ($erreur->company_id ? 'Entreprise n° ' . $erreur->company_id : '—') }}</small>
                                    </td>
                                    <td class="d"><span class="er-nb {{ $erreur->occurrences >= 10 ? 'fort' : '' }}">{{ $erreur->occurrences }}</span></td>
                                    <td>
                                        @if($erreur->statut === \App\Models\ErreurConsignee::RESOLUE)
                                            <span class="sa-badge vert" title="{{ $erreur->resolue_par }}"><i class="fa-solid fa-check"></i>Résolue</span>
                                        @else
                                            <span class="sa-badge rouge"><i class="fa-solid fa-circle-exclamation"></i>À traiter</span>
                                        @endif
                                    </td>
                                    <td class="d">
                                        <div class="er-ligne-actions">
                                            <a href="{{ route('superadmin.erreurs.show', $erreur->id) }}" class="sa-btn petit gris" title="Détail et trace"><i class="fa-solid fa-magnifying-glass"></i>Détail</a>
                                            @if($erreur->statut === \App\Models\ErreurConsignee::RESOLUE)
                                                <form method="POST" action="{{ route('superadmin.erreurs.rouvrir', $erreur->id) }}">@csrf
                                                    <button type="submit" class="sa-btn petit vide"><i class="fa-solid fa-rotate-left"></i>Rouvrir</button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('superadmin.erreurs.resoudre', $erreur->id) }}"
                                                      data-sa-confirmer="Marquer cette erreur résolue ?" data-sa-detail="{{ $erreur->reference }} quitte la liste « À traiter ». Elle reviendra si elle se reproduit." data-sa-bouton="Marquer résolue" data-sa-ton="normal">@csrf
                                                    <button type="submit" class="sa-btn petit"><i class="fa-solid fa-check"></i>Résolue</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="er-pied">
                    <span style="font-size:12px;color:#64748b">{{ $erreurs->total() }} erreur(s)</span>
                    {{ $erreurs->onEachSide(1)->links() }}
                </div>
            @endif
        </div>

        {{-- ── Alertes et purge ───────────────────────────────────────────── --}}
        <div class="sa-ligne egale">
            <div class="sa-carte">
                <div class="sa-carte-tete"><div><h3>Alertes par courriel</h3><p>Chaque erreur serveur est aussi envoyée à l'équipe technique.</p></div></div>
                <div class="er-mails">
                    @if($envoiPossible)
                        <span class="sa-badge vert"><i class="fa-solid fa-paper-plane"></i>Envoi actif</span>
                    @else
                        <span class="sa-badge orange"><i class="fa-solid fa-triangle-exclamation"></i>Aucun service d'envoi réel (MAIL_MAILER={{ config('mail.default') }})</span>
                    @endif
                    @foreach($destinataires as $adresse)
                        <span class="sa-badge bleu">{{ $adresse }}</span>
                    @endforeach
                </div>
                <p class="er-note">Un seul courriel par erreur toutes les {{ $periode }} minutes ; les occurrences suivantes sont comptées dans le courriel suivant. Destinataires : <code>ALERTES_ERREURS_DESTINATAIRES</code> dans le fichier .env (config/alertes.php). Jamais de courriel pour une page introuvable, un accès refusé, une session expirée ou un formulaire mal rempli.</p>
            </div>
            <div class="sa-carte">
                <div class="sa-carte-tete"><div><h3>Purger le journal</h3><p>Supprime définitivement des lignes du journal.</p></div></div>
                <div class="er-purge">
                    <form method="POST" action="{{ route('superadmin.erreurs.purger') }}" data-sa-confirmer="Purger les erreurs résolues ?" data-sa-detail="Les erreurs marquées résolues sont supprimées du journal." data-sa-bouton="Purger">@csrf
                        <input type="hidden" name="quoi" value="resolues">
                        <button type="submit" class="sa-btn gris"><i class="fa-solid fa-broom"></i>Erreurs résolues</button>
                    </form>
                    <form method="POST" action="{{ route('superadmin.erreurs.purger') }}" data-sa-confirmer="Purger les erreurs anciennes ?" data-sa-detail="Les erreurs dont la dernière occurrence date de plus de 30 jours sont supprimées." data-sa-bouton="Purger">@csrf
                        <input type="hidden" name="quoi" value="anciennes">
                        <button type="submit" class="sa-btn gris"><i class="fa-solid fa-calendar-xmark"></i>Plus de 30 jours</button>
                    </form>
                    <form method="POST" action="{{ route('superadmin.erreurs.purger') }}" data-sa-confirmer="Vider tout le journal ?" data-sa-detail="Toutes les erreurs, à traiter comme résolues, sont supprimées. Cette action ne peut pas être annulée." data-sa-bouton="Tout supprimer">@csrf
                        <input type="hidden" name="quoi" value="tout">
                        <button type="submit" class="sa-btn danger"><i class="fa-solid fa-trash-can"></i>Tout le journal</button>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
(function () {
    var b = document.getElementById('erCopier');
    if (!b) return;
    b.addEventListener('click', function () {
        var t = document.getElementById('erLien').textContent.trim();
        (navigator.clipboard ? navigator.clipboard.writeText(t) : Promise.reject()).then(function () {
            b.innerHTML = '<i class="fa-solid fa-check"></i>Copié';
        }).catch(function () {
            var r = document.createRange(); r.selectNodeContents(document.getElementById('erLien'));
            var s = window.getSelection(); s.removeAllRanges(); s.addRange(r);
        });
    });
})();
</script>
@endpush
