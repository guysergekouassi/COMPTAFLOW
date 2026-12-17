{{-- Note annexe : titre, tableau selon le type, renvois et commentaire. --}}
@php
    $note = $d['notes'][$p['note']];
    $gx = ($g['x'] ?? 9) - 0.8;
    $gw = ($g['right'] ?? 200.5) - $gx + 0.6;
    $gt = $g['titre'] ?? [46.7, 10.3];
    $gfs = $g['fs'] ?? 8.4;
    $rh = round($gfs * 0.3528 * 1.95, 2);
    $top = $gt[0] + $gt[1] * 0.3528 * 1.2 + 2.6;
    $n0 = fn ($v) => $v === null ? '' : (round($v) < 0 ? '-' : '') . number_format(abs(round($v)), 0, ',', ' ');
    $pc = fn ($v) => $v === null ? '' : number_format($v, 2, ',', ' ') . '%';
    $titre = 'NOTE ' . $p['note'] . ((string) $p['note'] === '2' ? ':' : ' :') . ' ' . e($note['titre']);
@endphp
@include('reporting.liasse.pages._corps', ['titre' => $titre])
<div class="lf-abs" style="left:{{ $gx }}mm; top:{{ $top }}mm; width:{{ $gw }}mm; font-size:{{ $gfs }}pt;">
    @include('reporting.liasse.pages.notes.' . $note['type'])
    @if(!empty($note['pied']))
        <div class="lf-pied" style="font-size:{{ $gfs * 0.86 }}pt">{!! nl2br(e($note['pied'])) !!}</div>
    @endif
    <div class="lf-com" style="font-size:{{ $gfs * 0.86 }}pt"><b>Commentaire :</b> {{ $ed('saisie.commentaire_' . \App\Services\Liasse\DossierLiasse::cle($p['note']), $note['commentaire'], '', ['type' => 'multi']) }}</div>
</div>
