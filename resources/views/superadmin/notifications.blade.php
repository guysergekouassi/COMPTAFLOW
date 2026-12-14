@extends('superadmin.layout', [
    'titre' => 'Messages et <span class="text-gradient">notifications</span>',
])

@php
    $icones = ['info' => 'fa-circle-info', 'success' => 'fa-circle-check', 'warning' => 'fa-triangle-exclamation', 'error' => 'fa-circle-xmark', 'chat' => 'fa-comment'];
@endphp

@push('styles')
<style>
/* Même présentation que la page Messages et notifications des entreprises. */
.sn { --bleu:#1e40af; --bord:#e5eaf2; --gris:#64748b; display:grid; grid-template-columns:minmax(0,1fr) 420px; min-height:calc(var(--vh100, 100vh) - 190px);
      background:#fff; border:1px solid var(--bord); border-radius:18px; overflow:hidden; box-shadow:0 10px 30px -18px rgba(15,23,42,.35); }
.content-wrapper .sa .sn > * { width:auto !important; }
@media (max-width:1100px){ .sn { grid-template-columns:minmax(0,1fr); } }
.sn-gauche { display:flex; flex-direction:column; min-width:0; min-height:0; }
.sn-droite { border-left:1px solid var(--bord); background:#fbfcfe; padding:18px 20px; }
@media (max-width:1100px){ .sn-droite { border-left:0; border-top:1px solid var(--bord); } }
.sn-tete { padding:16px 18px 10px; border-bottom:1px solid var(--bord); display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; }
.content-wrapper .sn-tete > * { width:auto !important; }
.sn-tete h2 { font-size:17px !important; font-weight:800 !important; margin:0 !important; color:#0f172a; }
.sn-tete small { color:var(--gris); font-size:12px; display:block; }
.sn-onglets { display:flex; gap:4px; background:#eef2f7; border-radius:10px; padding:3px; }
.sn-onglets button { border:0; background:transparent; padding:7px 14px; border-radius:8px; font-size:12.5px; font-weight:700; color:#475569; }
.sn-onglets button.on { background:#fff; color:var(--bleu); box-shadow:0 1px 3px rgba(15,23,42,.12); }
.sn-onglets .pastille { background:#ef4444; color:#fff; border-radius:10px; padding:0 6px; font-size:10.5px; margin-left:4px; }
.sn-liste { overflow-y:auto; flex:1; max-height:calc(var(--vh100, 100vh) - 270px); }
.sn-actions { padding:8px 18px; text-align:right; border-bottom:1px solid #f1f5f9; }
.notif { display:grid; grid-template-columns:34px minmax(0,1fr) auto; gap:12px; padding:13px 18px; border-bottom:1px solid #f1f5f9; }
.notif.non-lue { background:#eff6ff; cursor:pointer; }
.notif .ico { width:34px; height:34px; border-radius:10px; display:grid; place-items:center; font-size:14px; }
.notif .ico.info { background:#dbeafe; color:#1d4ed8; } .notif .ico.success { background:#dcfce7; color:#15803d; }
.notif .ico.warning { background:#fef3c7; color:#b45309; } .notif .ico.error { background:#fee2e2; color:#b91c1c; } .notif .ico.chat { background:#e0e7ff; color:#4338ca; }
.notif strong { font-size:13.5px; color:#0f172a; display:block; }
.notif p { font-size:13px; color:#475569; margin:2px 0; white-space:pre-wrap; }
.notif small { font-size:11.5px; color:#94a3b8; }
.notif .stat { text-align:right; white-space:nowrap; font-size:12px; color:#475569; }
.notif .stat b { display:block; font-size:15px; color:#0f172a; }
.sn-vide { margin:auto; text-align:center; color:var(--gris); padding:50px 20px; }
.sn-vide i { font-size:42px; color:#bfdbfe; }
.sn-vide h3 { font-size:16px !important; font-weight:800 !important; color:#0f172a; margin:10px 0 4px !important; }
.sn-form h3 { font-size:15px !important; font-weight:800 !important; color:#0f172a; margin:0 0 2px !important; }
.sn-form > p { font-size:12px; color:var(--gris); margin:0 0 12px; }
.sn-form label { display:block; font-size:12px; font-weight:700; color:#475569; margin:12px 0 5px; }
.sn-form input[type=text], .sn-form textarea, .sn-form select { width:100%; border:1px solid #dbe3ee; border-radius:10px; padding:8px 11px; font-size:13px; background:#fff; }
.sn-form textarea { min-height:110px; resize:vertical; }
.sn-choix { display:flex; gap:6px; flex-wrap:wrap; }
.content-wrapper .sn-choix > * { width:auto !important; }
.sn-choix label { margin:0; display:flex; align-items:center; gap:6px; border:1px solid #dbe3ee; background:#fff; border-radius:10px; padding:7px 11px; font-size:12.5px; font-weight:600; color:#334155; cursor:pointer; }
.sn-choix label:has(input:checked) { border-color:#2563eb; background:#eff6ff; color:#1e40af; }
.sn-entreprises { border:1px solid #dbe3ee; border-radius:10px; background:#fff; max-height:190px; overflow:auto; padding:4px 0; margin-top:6px; }
.sn-entreprises label { display:flex; gap:8px; align-items:center; margin:0; padding:5px 11px; font-weight:500; font-size:12.5px; color:#334155; cursor:pointer; }
.sn-entreprises label:hover { background:#f8fafc; }
.sn-recherche { margin-top:6px; }
</style>
@endpush

@section('contenu')
<div class="sn">
    <div class="sn-gauche">
        <div class="sn-tete">
            <div><h2>Plateforme</h2><small>Notifications qui vous sont adressées et annonces que vous avez envoyées.</small></div>
            <div class="sn-onglets" role="tablist">
                <button type="button" class="on" data-onglet="recues">Reçues @if($nonLues)<span class="pastille" id="snPastille">{{ $nonLues }}</span>@endif</button>
                <button type="button" data-onglet="envoyees">Annonces envoyées</button>
            </div>
        </div>

        <div class="sn-liste" id="snRecues">
            @if($nonLues)
                <div class="sn-actions"><button type="button" class="sa-btn vide petit" id="snToutLire"><i class="fa-solid fa-check-double"></i>Tout marquer comme lu</button></div>
            @endif
            @forelse($recues as $n)
                <div class="notif {{ $n->is_read ? '' : 'non-lue' }}" data-id="{{ $n->id }}">
                    <div class="ico {{ $n->type }}"><i class="fas {{ $icones[$n->type] ?? 'fa-bell' }}"></i></div>
                    <div>
                        <strong>{{ $n->title }}</strong>
                        <p>{{ $n->message }}</p>
                        <small>{{ $n->sender && $n->sender_id != auth()->id() ? trim($n->sender->name . ' ' . $n->sender->last_name) . ' · ' : '' }}{{ $n->company?->company_name ? $n->company->company_name . ' · ' : '' }}{{ $n->created_at?->locale('fr')->diffForHumans() }}</small>
                    </div>
                    <div></div>
                </div>
            @empty
                <div class="sn-vide"><i class="fa-regular fa-bell"></i><h3>Aucune notification</h3><p>Les alertes de la plateforme qui vous sont adressées apparaîtront ici.</p></div>
            @endforelse
        </div>

        <div class="sn-liste" id="snEnvoyees" style="display:none">
            @forelse($envoyees as $a)
                <div class="notif">
                    <div class="ico {{ $a->type }}"><i class="fas {{ $icones[$a->type] ?? 'fa-bullhorn' }}"></i></div>
                    <div>
                        <strong>{{ $a->titre }}</strong>
                        <p>{{ \Illuminate\Support\Str::limit($a->message, 220) }}</p>
                        <small>{{ $a->date?->locale('fr')->translatedFormat('j F Y à H:i') }} · {{ $a->entreprises }} entreprise(s)</small>
                    </div>
                    <div class="stat"><b>{{ $a->lues }} / {{ $a->destinataires }}</b>lue(s)</div>
                </div>
            @empty
                <div class="sn-vide"><i class="fa-solid fa-bullhorn"></i><h3>Aucune annonce envoyée</h3><p>Utilisez le formulaire pour prévenir les entreprises (maintenance, nouveauté, rappel…).</p></div>
            @endforelse
        </div>
    </div>

    <div class="sn-droite">
        <form class="sn-form" method="POST" action="{{ route('superadmin.notifications.annonce') }}" id="snForm">
            @csrf
            <h3><i class="fa-solid fa-bullhorn me-1 text-primary"></i>Nouvelle annonce</h3>
            <p>Chaque destinataire la reçoit dans l'onglet Notifications de son entreprise.</p>

            <label for="snTitre">Titre</label>
            <input type="text" id="snTitre" name="titre" value="{{ old('titre') }}" maxlength="255" placeholder="Ex. Maintenance prévue samedi" required>

            <label for="snMessage">Message</label>
            <textarea id="snMessage" name="message" maxlength="5000" placeholder="Le texte que liront les utilisateurs…" required>{{ old('message') }}</textarea>

            <label>Nature</label>
            <div class="sn-choix">
                @foreach($types as $k => $v)
                    <label><input type="radio" name="type" value="{{ $k }}" @checked(old('type', 'info') === $k)> <i class="fas {{ $icones[$k] }}"></i>{{ $v }}</label>
                @endforeach
            </div>

            <label>Destinataires</label>
            <div class="sn-choix">
                <label><input type="radio" name="destinataires" value="admins" @checked(old('destinataires', 'admins') === 'admins')>Administrateurs</label>
                <label><input type="radio" name="destinataires" value="tous" @checked(old('destinataires') === 'tous')>Tous les utilisateurs</label>
            </div>

            <label>Entreprises</label>
            <div class="sn-choix">
                <label><input type="radio" name="cible" value="toutes" @checked(old('cible', 'toutes') === 'toutes')>Toutes ({{ $companies->count() }})</label>
                <label><input type="radio" name="cible" value="choix" @checked(old('cible') === 'choix')>Choisir</label>
            </div>
            <div id="snChoixEntreprises" style="{{ old('cible') === 'choix' ? '' : 'display:none' }}">
                <input type="text" class="sn-recherche" id="snRecherche" placeholder="Rechercher une entreprise">
                <div class="sn-entreprises">
                    @foreach($companies as $co)
                        <label data-nom="{{ mb_strtolower($co->company_name) }}"><input type="checkbox" name="company_ids[]" value="{{ $co->id }}" @checked(in_array($co->id, old('company_ids', [])))>{{ $co->company_name }}</label>
                    @endforeach
                </div>
            </div>

            <div style="margin-top:16px; display:flex; justify-content:flex-end;">
                <button type="submit" class="sa-btn" data-sa-confirmer="Envoyer cette annonce ?" data-sa-detail="Elle sera déposée immédiatement dans les notifications des destinataires choisis." data-sa-bouton="Envoyer" data-sa-ton="normal"><i class="fa-solid fa-paper-plane"></i>Envoyer l'annonce</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const jeton = document.querySelector('meta[name="csrf-token"]')?.content || '';
    document.querySelectorAll('.sn-onglets button').forEach(b => b.addEventListener('click', () => {
        document.querySelectorAll('.sn-onglets button').forEach(x => x.classList.toggle('on', x === b));
        document.getElementById('snRecues').style.display = b.dataset.onglet === 'recues' ? '' : 'none';
        document.getElementById('snEnvoyees').style.display = b.dataset.onglet === 'envoyees' ? '' : 'none';
    }));

    function decompter(n) {
        const p = document.getElementById('snPastille');
        if (!p) return;
        const reste = Math.max(0, parseInt(p.textContent, 10) - n);
        p.textContent = reste; if (!reste) p.remove();
    }
    document.querySelectorAll('.notif.non-lue[data-id]').forEach(el => el.addEventListener('click', () => {
        if (!el.classList.contains('non-lue')) return;
        el.classList.remove('non-lue'); decompter(1);
        fetch('{{ url('/notifications') }}/' + el.dataset.id + '/read', {method: 'POST', headers: {'X-CSRF-TOKEN': jeton, 'Accept': 'application/json'}});
    }));
    document.getElementById('snToutLire')?.addEventListener('click', function () {
        fetch('{{ route('notifications.tout_lire') }}', {method: 'POST', headers: {'X-CSRF-TOKEN': jeton, 'Accept': 'application/json'}})
            .then(() => { document.querySelectorAll('.notif.non-lue').forEach(e => e.classList.remove('non-lue')); document.getElementById('snPastille')?.remove(); this.parentElement.remove(); });
    });

    const zone = document.getElementById('snChoixEntreprises');
    document.querySelectorAll('input[name="cible"]').forEach(r => r.addEventListener('change', () => { zone.style.display = r.value === 'choix' && r.checked ? '' : 'none'; }));
    document.getElementById('snRecherche')?.addEventListener('input', function () {
        const t = this.value.trim().toLocaleLowerCase('fr');
        zone.querySelectorAll('label[data-nom]').forEach(l => l.style.display = !t || l.dataset.nom.includes(t) ? '' : 'none');
    });
});
</script>
@endpush
