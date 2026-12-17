{{-- Fiche R1 : cotes relevées sur le modèle (px à 150 dpi / 5.906). --}}
@php
    $id = $d['ident'];
    $s = $d['saisies'];
    $k = 5.906;
    $mm = fn ($px) => round($px / $k, 2);
    $t = fn ($v) => ($v === null || trim((string) $v) === '') ? '-' : $v;
    $code = fn ($c, $x, $y, $w = 37) => '<div class="lf-abs" style="left:' . $mm($x) . 'mm;top:' . $mm($y - 11) . 'mm;width:' . $mm($w) . 'mm;height:' . $mm(23) . 'mm;background:#e7e6e6;border:0.25mm solid #808080;border-right-width:.4mm;border-bottom-width:.4mm;text-align:center;font-weight:bold;font-size:6.6pt;line-height:' . $mm(21) . 'mm">' . $c . '</div>';
    $val = fn ($v, $x1, $x2, $y, $opt = '') => '<div class="lf-abs" style="left:' . $mm($x1) . 'mm;top:' . $mm($y - 12) . 'mm;width:' . $mm($x2 - $x1) . 'mm;height:' . $mm(25) . 'mm;line-height:' . $mm(25) . 'mm;text-align:center;font-weight:bold;font-size:7.4pt;border-bottom:0.3mm solid #808080;border-right:0.3mm solid #808080;overflow:hidden;white-space:nowrap;' . $opt . '">' . e($v) . '</div>';
    $lib = fn ($v, $cx, $y, $w = 600, $opt = '') => '<div class="lf-abs" style="left:' . $mm($cx - $w / 2) . 'mm;width:' . $mm($w) . 'mm;top:' . $mm($y - 9) . 'mm;text-align:center;font-size:6.4pt;' . $opt . '">' . $v . '</div>';
    $txt = fn ($v, $x, $y, $opt = '') => '<div class="lf-abs" style="left:' . $mm($x) . 'mm;top:' . $mm($y - 9) . 'mm;font-size:6.6pt;white-space:nowrap;' . $opt . '">' . $v . '</div>';
    $bleu = 'background:#ddebf7;';
    $prec = $d['precedent'];
    $dureePrec = $prec ? (int) round(\Carbon\Carbon::parse($prec->date_debut)->floatDiffInMonths(\Carbon\Carbon::parse($prec->date_fin)->addDay())) : '';
    $banques = array_pad(array_slice($id['banques'] ?? [], 0, \App\Services\Liasse\IdentificationEntreprise::MAX_LIGNES['banques']), \App\Services\Liasse\IdentificationEntreprise::MAX_LIGNES['banques'], []);
    $approuve = ($s['approuve'] ?? '') === 'oui';
@endphp
@include('reporting.liasse.pages._corps', ['titre' => 'FICHE&nbsp; R1 : FICHE D\'IDENTIFICATION ET RENSEIGNEMENTS DIVERS 1'])
<div class="lf-abs" style="left:{{ $mm(106) }}mm; top:{{ $mm(329) }}mm; width:{{ $mm(1026) }}mm; height:{{ $mm(1131) }}mm; border-left:0.25mm solid #808080; border-bottom:0.25mm solid #808080; border-top:0.25mm solid #808080;"></div>
@foreach(['ZA' => 344, 'ZB' => 379, 'ZC' => 410, 'ZE' => 441, 'ZG' => 494, 'ZJ' => 547, 'ZK' => 600, 'ZL' => 653, 'ZM' => 714, 'ZO' => 768, 'ZP' => 822, 'ZQ' => 901, 'ZR' => 975, 'ZS' => 1069, 'ZT' => 1156, 'ZU' => 1223, 'ZV' => 1288] as $c => $y)
    {!! $code($c, 107, $y) !!}
@endforeach
{!! $txt('EXERCICE COMPTABLE :', 157, 344) !!}
{!! $txt('DU:', 798, 344) !!}{!! $val($id['debut']->format('d/m/Y'), 826, 953, 342, 'border:0;border-bottom:0.2mm dashed #7f7f7f') !!}
{!! $txt('AU:', 956, 344) !!}{!! $val($id['fin']->format('d/m/Y'), 985, 1130, 342, 'border:0;border-bottom:0.2mm dashed #7f7f7f') !!}
{!! $val($ed('saisie.date_arrete', $s['date_arrete'] ?? '', $id['fin']->format('d/m/Y'), ['type' => 'date']), 581, 724, 379, 'border-left:0.3mm solid #808080;border-top:0.3mm solid #808080') !!}
{!! $code('ZD', 1016, 383, 39) !!}
{!! $txt('EXERCICE PRECEDENT CLOS LE :', 157, 410) !!}
{!! $val($prec ? \Carbon\Carbon::parse($prec->date_fin)->format('d/m/Y') : '', 581, 724, 410, 'border-left:0.3mm solid #808080') !!}
{!! $txt('DUREE EXERCICE PRECEDENT EN MOIS :', 757, 410) !!}{!! $val($dureePrec, 1055, 1132, 410, 'border-left:0.3mm solid #808080') !!}
{!! $val($ed('ident.greffe', $id['greffe'], '-'), 155, 222, 441) !!}{!! $val($ed('ident.rccm', $id['rccm'], '-'), 222, 443, 441) !!}
{!! $lib('Greffe', 189, 463, 80) !!}{!! $lib('N°Registre du Commerce', 333, 463, 230) !!}
{!! $code('ZF', 724, 441, 31) !!}{!! $val($ed('ident.idu', $id['idu'], '-'), 755, 1055, 441) !!}{!! $lib('N° Répertoire des entités', 905, 463, 300) !!}
{!! $val($ed('ident.cnps', $id['cnps'], '-'), 155, 404, 494) !!}{!! $code('ZH', 405, 494, 40) !!}{!! $val($ed('ident.code_importateur', $id['code_importateur'], '0'), 445, 724, 494, $bleu) !!}{!! $code('ZI', 886, 494, 34) !!}{!! $val($ed('ident.code_activite', $id['code_activite'], '-'), 920, 1132, 494) !!}
{!! $lib('N° de caisse sociale', 280, 515, 250) !!}{!! $lib('N° Code Importateur', 585, 515, 280) !!}{!! $lib('Code activité principale', 1026, 515, 212) !!}
{!! $val($ed('ident.denomination', $id['denomination']), 155, 918, 547) !!}{!! $val($ed('ident.sigle', $id['sigle'], '-'), 918, 1132, 547) !!}
{!! $lib('Désignation de l\'entité', 538, 568) !!}{!! $lib('Sigle', 1026, 568, 212) !!}
{!! $val($ed('ident.telephone', $id['telephone'], '-'), 155, 404, 600) !!}{!! $val($ed('ident.email', $id['email'], '-', ['type' => 'email']), 404, 754, 600, 'color:#0563c1;text-decoration:underline') !!}{!! $val($ed('ident.bp_code', $id['bp_code'], '0'), 754, 825, 600, $bleu) !!}{!! $val($ed('ident.boite_postale', $id['boite_postale'], '0'), 825, 920, 600, $bleu) !!}{!! $val($ed('ident.ville', $id['ville'], '-'), 920, 1132, 600) !!}
{!! $lib('N° de téléphone', 280, 621, 250) !!}{!! $lib('Adresse e-mail', 580, 621, 350) !!}{!! $lib('Code', 790, 621, 70) !!}{!! $lib('Boîte Postale', 873, 621, 95) !!}{!! $lib('Ville', 1026, 621, 212) !!}
{!! $val($ed('ident.adresse', $id['adresse'], '-'), 155, 1132, 653) !!}{!! $lib('Adresse géographique complète (Immeuble, rue, quartier, ville, pays)', 643, 674, 900) !!}
{!! $code('ZN', 886, 695, 34) !!}
{!! $val($ed('ident.activite', $id['activite'], '-'), 155, 886, 714) !!}{!! $val($ed('ident.capacite', $id['capacite'], '100,00%'), 886, 1132, 714) !!}
{!! $lib('Désignation précise de l\'activité principale exercée par l\'entité', 521, 735, 730) !!}{!! $lib('% Capacité production utile', 1009, 735, 246) !!}
{!! $val($ed('ident.contact', $id['contact'], '-'), 155, 1132, 768) !!}{!! $lib('Nom, adresse, téléphone, adresse e-mail et qualité de la personne à contacter en cas de demande', 643, 789, 977) !!}
{!! $val($ed('ident.etablissement_etats', $id['etablissement_etats'], '-'), 155, 1132, 822) !!}{!! $lib('Nom, adresse, téléphone et e-mail du salarié de l\'entité ou<br>du professionnel comptable inscrit à l\'Ordre des Experts-comptables ayant établi les états financiers', 643, 844, 977, 'line-height:' . $mm(21.5) . 'mm') !!}
{!! $val($ed('ident.expert_visa', $id['expert_visa'], '-'), 155, 1132, 901) !!}{!! $lib('Nom, adresse, téléphone, e-mail et numéro d\'inscription à l\'Ordre des Experts-comptables<br>de l\'Expert comptable ayant délivré l\'attestation de visa', 643, 923, 977, 'line-height:' . $mm(21.5) . 'mm') !!}
{!! $val($ed('ident.expert_cac', $id['expert_cac'], '0'), 155, 1132, 975, $bleu) !!}{!! $lib('Nom, adresse, téléphone, e-mail et numéro d\'inscription à l\'Ordre des Experts-comptables<br>de l\'Expert comptablble ayant délivré l\'attestation d\'exécution de la mission du commissariat aux comptes', 643, 996, 977, 'line-height:' . $mm(21.5) . 'mm') !!}
<div class="lf-abs {{ empty($pdf) ? 'lf-case' : '' }}" style="left:{{ $mm(886) }}mm; top:{{ $mm(1028) }}mm; width:{{ $mm(34) }}mm; height:{{ $mm(28) }}mm; border:0.25mm solid #808080; text-align:center; font-weight:bold; font-size:8pt; line-height:{{ $mm(26) }}mm" @if(empty($pdf)) data-champ="saisie.approuve" data-valeur="non" title="Cliquez pour cocher" @endif>{{ !$approuve && isset($s['approuve']) ? 'X' : '' }}</div>
<div class="lf-abs {{ empty($pdf) ? 'lf-case' : '' }}" style="left:{{ $mm(1016) }}mm; top:{{ $mm(1028) }}mm; width:{{ $mm(39) }}mm; height:{{ $mm(28) }}mm; border:0.25mm solid #000; border-right-width:.5mm; border-bottom-width:.5mm; text-align:center; font-weight:bold; font-size:8pt; line-height:{{ $mm(26) }}mm" @if(empty($pdf)) data-champ="saisie.approuve" data-valeur="oui" title="Cliquez pour cocher" @endif>{{ $approuve || !isset($s['approuve']) ? 'X' : '' }}</div>
{!! $lib('Non', 903, 1069, 60) !!}{!! $lib('Oui', 1036, 1069, 60) !!}
{!! $lib('Etats financiers approuvés par l\'Assemblée<br>Générale (cocher la case)', 978, 1091, 300, 'line-height:' . $mm(17) . 'mm') !!}
{!! $code('ZW', 725, 1132, 30) !!}
<table class="lf-t lf-abs" style="left:{{ $mm(724) }}mm; top:{{ $mm(1143) }}mm; width:{{ $mm(408) }}mm; font-size:6.4pt;">
    <colgroup><col style="width:{{ $mm(196) }}mm"><col style="width:{{ $mm(212) }}mm"></colgroup>
    <tr style="height:{{ $mm(23) }}mm"><td colspan="2" class="c b" style="font-weight:bold">Domiciliations bancaires</td></tr>
    <tr style="height:{{ $mm(24) }}mm"><td class="c">Banque</td><td class="c">Numéro de compte</td></tr>
    @foreach($banques as $i => $b)
        <tr style="height:{{ $mm(22) }}mm"><td style="font-weight:bold; font-size:7.2pt; padding-left:3mm">{{ $ed('ident.banques.' . $i . '.banque', $b['banque'] ?? '') }}</td><td style="font-weight:bold; font-size:7.2pt; padding-left:3mm">{{ $ed('ident.banques.' . $i . '.compte', $b['compte'] ?? '') }}</td></tr>
    @endforeach
</table>
{!! $val($ed('ident.signataire', $id['signataire'], '-'), 155, 668, 1156, 'border-left:0') !!}{!! $lib('Nom du signataire des états financiers', 411, 1179, 513) !!}
{!! $val($ed('ident.qualite_signataire', $id['qualite_signataire'], '-'), 155, 668, 1223) !!}{!! $lib('Qualité du signataire des états financiers', 411, 1245, 513) !!}
{!! $val($ed('saisie.date_signature', $s['date_signature'] ?? '', '', ['type' => 'date']), 155, 668, 1288) !!}{!! $lib('Date de signature', 411, 1311, 513) !!}
<div class="lf-abs" style="left:{{ $mm(155) }}mm; top:{{ $mm(1343) }}mm; width:{{ $mm(513) }}mm; height:{{ $mm(89) }}mm; border:0.25mm solid #808080; border-right-width:.4mm; border-bottom-width:.4mm;"></div>
{!! $lib('Signature', 411, 1442, 513) !!}
