{{--
    Choix de l'abonnement : offre + mensuel / annuel (+ date de début).

    Champs postés : offre_id, periodicite (mensuel|annuel), date_debut_abonnement.
    À valider avec GestionAbonnements::reglesDeChoix() puis à passer à
    GestionAbonnements::souscrire($company, $request->only([...])).

    @param  string|null  $cible       'entreprise' (défaut), 'cabinet', ou null : toutes, groupées
    @param  string       $prefixe     préfixe des identifiants HTML (plusieurs fois sur une page)
    @param  bool         $avecDate    afficher la date de début (défaut : oui)
    @param  bool         $requis      champs obligatoires (défaut : oui)
    @param  string       $nomDate     nom du champ de date (défaut : date_debut_abonnement)
    @param  Collection   $offres      facultatif : sinon, les offres actives sont chargées
--}}
@php
    $cible = array_key_exists('cible', get_defined_vars()) ? $cible : 'entreprise';
    $prefixe = $prefixe ?? 'abo';
    $avecDate = $avecDate ?? true;
    $requis = $requis ?? true;
    $nomDate = $nomDate ?? 'date_debut_abonnement';
    if (!isset($offres)) {
        $offres = \App\Services\Abonnements\GestionAbonnements::disponible()
            ? \App\Models\OffreAbonnement::actives()->when($cible, fn ($q) => $q->where('cible', $cible))->orderBy('cible')->orderBy('niveau')->get()
            : collect();
    } elseif ($cible) {
        $offres = $offres->where('cible', $cible)->values();
    }
    $offreChoisie = old('offre_id', $offreChoisie ?? optional($offres->first())->id);
    $periodeChoisie = old('periodicite', $periodeChoisie ?? 'mensuel');
    $fcfa = fn ($v) => number_format((float) $v, 0, ',', ' ') . ' F';
@endphp

@if($offres->isEmpty())
    <div class="ab-encart alerte" style="background:#fff7ed;border:1px solid #fed7aa;color:#9a3412;border-radius:12px;padding:12px 14px;font-size:13px;">
        Aucune offre d'abonnement active{{ $cible ? ' pour ce type de titulaire' : '' }}. Créez-en une dans « Offres ».
    </div>
@else
<div class="ab-choix" id="{{ $prefixe }}-choix">
    <div class="mb-3">
        <label for="{{ $prefixe }}-offre" class="form-label">Offre d'abonnement @if($requis)<span class="text-danger">*</span>@endif</label>
        <select name="offre_id" id="{{ $prefixe }}-offre" class="form-select no-search" @if($requis) required @endif>
            @foreach($offres->groupBy('cible') as $groupe => $liste)
                @if(!$cible)<optgroup label="{{ \App\Models\OffreAbonnement::CIBLES[$groupe] ?? $groupe }}">@endif
                @foreach($liste as $offre)
                    <option value="{{ $offre->id }}" data-cible="{{ $offre->cible }}"
                            data-mensuel="{{ $offre->prix_mensuel }}" data-duree="{{ $offre->duree_mois }}"
                            @selected((string) $offreChoisie === (string) $offre->id)>
                        {{ $offre->nom }} — {{ $fcfa($offre->prix_mensuel) }}/mois
                    </option>
                @endforeach
                @if(!$cible)</optgroup>@endif
            @endforeach
        </select>
        @error('offre_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    </div>

    <div class="mb-3">
        <label class="form-label">Paiement @if($requis)<span class="text-danger">*</span>@endif</label>
        <div class="ab-choix-periode">
            <label class="ab-option">
                <input type="radio" name="periodicite" value="mensuel" @checked($periodeChoisie !== 'annuel')>
                <span><b>Mensuel</b><small id="{{ $prefixe }}-prix-mensuel">—</small></span>
            </label>
            <label class="ab-option">
                <input type="radio" name="periodicite" value="annuel" @checked($periodeChoisie === 'annuel')>
                <span><b>Annuel</b><small id="{{ $prefixe }}-prix-annuel">—</small></span>
            </label>
        </div>
        @error('periodicite')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    </div>

    @if($avecDate)
        <div class="mb-2">
            <label for="{{ $prefixe }}-debut" class="form-label">Début de l'abonnement</label>
            <input type="date" name="{{ $nomDate }}" id="{{ $prefixe }}-debut" class="form-control"
                   value="{{ old($nomDate, now()->toDateString()) }}">
        </div>
    @endif
    <div class="small text-muted" id="{{ $prefixe }}-resume" style="font-size:12.5px;"></div>
</div>
<script>
(function () {
    var p = @json($prefixe);
    var bloc = document.getElementById(p + '-choix');
    if (!bloc) return;
    var fmt = function (v) { return Math.round(v).toLocaleString('fr-FR').replace(/ | /g, ' ') + ' F'; };
    function maj() {
        var opt = document.getElementById(p + '-offre').selectedOptions[0];
        if (!opt) return;
        var mensuel = parseFloat(opt.dataset.mensuel || 0), duree = parseInt(opt.dataset.duree || 1, 10);
        document.getElementById(p + '-prix-mensuel').textContent = fmt(mensuel * duree) + (duree > 1 ? ' / ' + duree + ' mois' : ' / mois');
        document.getElementById(p + '-prix-annuel').textContent = fmt(mensuel * 12) + ' / an (' + fmt(mensuel) + ' × 12)';
        var annuel = bloc.querySelector('input[name=periodicite][value=annuel]').checked;
        var mois = annuel ? 12 : duree;
        var debutEl = document.getElementById(p + '-debut');
        var texte = 'Montant de la période : ' + fmt(mensuel * mois) + ' pour ' + mois + ' mois';
        if (debutEl && debutEl.value) {
            var d = new Date(debutEl.value + 'T00:00:00');
            var jour = d.getDate();
            d.setMonth(d.getMonth() + mois);
            if (d.getDate() !== jour) d.setDate(0);
            d.setDate(d.getDate() - 1);
            texte += ' · échéance le ' + d.toLocaleDateString('fr-FR');
        }
        document.getElementById(p + '-resume').textContent = texte + '.';
    }
    bloc.addEventListener('change', maj);
    bloc.addEventListener('input', maj);
    bloc.majChoixOffre = maj;
    maj();
})();
</script>
@endif
