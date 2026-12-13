<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Guide d'utilisation — Flow Compta</title>
<style>
    @page { margin: 60px 42px 50px 42px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 10pt; color: #1e293b; line-height: 1.45; }
    .couverture { page-break-after: always; text-align: center; padding-top: 170px; }
    .couverture .bandeau { background: #1e40af; color: #fff; padding: 40px 30px; border-radius: 10px; }
    .couverture h1 { font-size: 28pt; margin: 0 0 10px; color: #fff; }
    .couverture .sous { font-size: 13pt; color: #dbeafe; }
    .couverture .edition { margin-top: 60px; color: #64748b; font-size: 10pt; }
    .sommaire { }
    .sommaire h2 { font-size: 18pt; color: #1e40af; border-bottom: 2px solid #1e40af; padding-bottom: 6px; }
    .sommaire table { width: 100%; border-collapse: collapse; }
    .sommaire td { padding: 7px 4px; border-bottom: 1px dotted #cbd5e1; font-size: 11pt; }
    .sommaire a { color: #1e293b; text-decoration: none; }
    .gd-chap { page-break-before: always; }
    h2 { font-size: 16pt; color: #1e40af; border-bottom: 2px solid #1e40af; padding-bottom: 5px; margin: 0 0 12px; }
    h3 { font-size: 12pt; color: #1e3a8a; margin: 16px 0 6px; }
    table { width: 100%; border-collapse: collapse; margin: 8px 0 12px; }
    th { background: #1e40af; color: #fff; text-align: left; padding: 6px; font-size: 9pt; }
    td { border: 1px solid #e2e8f0; padding: 5px 6px; font-size: 9pt; vertical-align: top; }
    tbody tr:nth-child(even) td { background: #f1f5f9; }
    .sommaire td { border-left: 0; border-right: 0; border-top: 0; background: none !important; }
    .gd-note, .gd-astuce, .gd-attention { padding: 8px 10px; margin: 10px 0; border-left: 4px solid; font-size: 9.5pt; }
    .gd-note { background: #eff6ff; border-color: #2563eb; }
    .gd-astuce { background: #ecfdf5; border-color: #059669; }
    .gd-attention { background: #fff7ed; border-color: #ea580c; }
    .gd-chemin { color: #1e40af; font-weight: bold; }
    li { margin-bottom: 3px; }
</style>
</head>
<body>
    <div class="couverture">
        <div class="bandeau">
            <h1>Guide d'utilisation</h1>
            <div class="sous">Flow Compta — comptabilité SYSCOHADA</div>
        </div>
        <p style="margin-top:30px;font-size:12pt;">Guide de l'administrateur : paramétrage, saisie, imports, états, analytique et gouvernance.</p>
        <div class="edition">Édition du {{ $dateEdition }}</div>
    </div>

    <div class="sommaire">
        <h2>Sommaire</h2>
        <table>
            @foreach($chapitres as $id => $titre)
                <tr><td><a href="#{{ $id }}">{{ $titre }}</a></td></tr>
            @endforeach
        </table>
    </div>

    @include('guides.admin_contenu')
</body>
</html>
