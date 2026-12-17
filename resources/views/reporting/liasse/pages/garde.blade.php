{{-- Page de garde (dépôt DGI). --}}
@php
    $id = $d['ident'];
    $smt = $d['regime'] === 'smt';
    $tiret = fn ($v) => ($v === null || trim((string) $v) === '') ? '-' : $v;
    $docs = ['Fiche d\'identification et renseignements divers', 'Bilan', 'Compte de résultat', 'Tableau des flux de trésorerie', 'Notes annexes', 'Etats supplémentaires DGI'];
    $coches = [true, true, true, !$smt, true, true];
    $L = 'position:absolute;';
@endphp
<div class="lf-abs" style="left:7.9mm; top:21.9mm; width:194.2mm; height:253.2mm; border:0.25mm solid #595959;"></div>
@foreach(['REPUBLIQUE' => 28.3, 'MINISTERE' => 34.5, 'DIRECTION' => 42] as $t => $y)
    <div class="lf-abs" style="left:7.9mm; width:194.2mm; top:{{ $y }}mm; text-align:center; font-size:8.8pt;">{{ $t }}</div>
@endforeach
<div class="lf-cal">
    <div class="lf-abs" style="left:7.9mm; width:194.2mm; top:64.4mm; text-align:center; font-size:9.6pt;">CENTRE DE DEPOT DE</div>
    <div class="lf-abs" style="left:68mm; width:73mm; top:69.2mm; text-align:center; font-size:9.6pt; font-weight:bold; border-bottom:0.2mm dashed #7f7f7f; height:4.2mm;">{{ $ed('ident.centre_depot', $id['centre_depot'], '-') }}</div>
    <div class="lf-abs" style="left:7.9mm; width:194.2mm; top:86.6mm; text-align:center; font-size:12.4pt; font-weight:bold; line-height:1.2;">ETATS FINANCIERS NORMALISES<br>SYSTEME COMPTABLE OHADA (SYSCOHADA)</div>
    <div class="lf-abs" style="left:7.9mm; width:194.2mm; top:107.4mm; text-align:center; font-size:9.6pt;">EXERCICE CLOS LE</div>
    <div class="lf-abs" style="left:89mm; width:32mm; top:112.4mm; text-align:center; font-size:9.6pt; font-weight:bold; border-bottom:0.2mm dotted #000; height:4.2mm;">{{ $id['fin']->format('d/m/Y') }}</div>
</div>
<div class="lf-abs" style="left:7.9mm; width:194.2mm; top:131.1mm; height:5.4mm; border-top:0.25mm solid #595959; border-bottom:0.25mm solid #595959; text-align:center; font-weight:bold; font-size:10pt; line-height:5mm;">DESIGNATION DE L'ENTITE</div>
@foreach([
    ['DENOMINATION SOCIALE :', $ed('ident.denomination', $id['denomination']), 141.7, 146.4],
    ['SIGLE USUEL :', $ed('ident.sigle', $id['sigle'], '-'), 158.9, 163.1, 'left:47mm'],
    ['ADRESSE COMPLETE :', $ed('ident.adresse', $id['adresse'], '-'), 166.9, 171.4, 'left:47mm'],
    ['N° COMPTE CONTRIBUABLE (NCC) :', $ed('ident.ncc', $id['ncc'], '-', ['type' => 'ncc']), 174.3, 178.7],
    ['N° DE TELEDECLARANT (NTD):', $ed('ident.ntd', $id['ntd'], '-'), 180.3, 184.8],
] as $r)
    <div class="lf-abs" style="left:10.5mm; top:{{ $r[2] - 0.2 }}mm; font-size:8pt;">{{ $r[0] }}</div>
    <div class="lf-abs lf-cal" style="{{ $r[4] ?? 'left:69mm' }}; top:{{ $r[2] - 0.3 }}mm; font-size:8.8pt; font-weight:bold;">{{ $r[1] }}</div>
    <div class="lf-abs" style="left:10.5mm; width:189mm; top:{{ $r[3] }}mm; border-top:0.2mm dashed #7f7f7f;"></div>
@endforeach
<div class="lf-abs" style="left:10.5mm; top:147.3mm; font-size:5.8pt; font-family:'Times New Roman',Times,serif;">(ou nom et prénoms de l'exploitant)</div>
<div class="lf-abs" style="left:10.5mm; width:189mm; top:155mm; border-top:0.2mm dashed #7f7f7f;"></div>
<div class="lf-abs" style="left:7.9mm; width:194.2mm; top:188.2mm; text-align:center; font-size:9.4pt; font-weight:bold;">{{ $d['systeme'] }}</div>
<div class="lf-abs" style="left:10mm; width:95mm; top:195.4mm; text-align:center; font-size:8.6pt; font-weight:bold;">Documents déposés</div>
<div class="lf-abs" style="left:114mm; width:86mm; top:195.4mm; text-align:center; font-size:8.6pt; font-weight:bold;">Réservé à la Direction Générale des Impôts</div>
<table class="lf-abs lf-t" style="left:10.2mm; top:204.8mm; width:94.8mm; font-size:8pt;">
    <colgroup><col style="width:85.2mm"><col style="width:9.6mm"></colgroup>
    @foreach($docs as $i => $lib)
        <tr style="height:5.8mm"><td style="padding-left:3mm">{{ $lib }}</td><td class="c lf-cal" style="font-weight:bold; font-size:9.5pt;">{{ $coches[$i] ? 'X' : '' }}</td></tr>
    @endforeach
    <tr style="height:14.3mm"><td></td><td></td></tr>
    <tr style="height:5.4mm"><td style="padding-left:3mm">Nombre de pages déposées par exemplaire :</td><td class="c lf-cal b">{{ $d['nbPages'] }}</td></tr>
    <tr style="height:4.8mm"><td style="padding-left:3mm">Nombre d'exemplaires déposés :</td><td class="c lf-cal b">{{ $ed('saisie.nb_exemplaires', $d['saisies']['nb_exemplaires'] ?? '', '', ['type' => 'nombre']) }}</td></tr>
    <tr style="height:5mm"><td colspan="2"></td></tr>
</table>
<table class="lf-abs lf-t" style="left:114.3mm; top:204.8mm; width:85.7mm; font-size:6.8pt;">
    <tr style="height:23.2mm"><td class="c" style="vertical-align:top">Date de dépôt</td></tr>
    <tr style="height:26mm"><td class="c" style="vertical-align:top">Nom de l'agent de la DGI ayant réceptionné le dépôt</td></tr>
    <tr style="height:14.6mm"><td class="c" style="vertical-align:top">Signature de l'agent et cachet du service</td></tr>
</table>
