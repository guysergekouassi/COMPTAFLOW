{{-- En-tête commun des pages de l'inscription par Google (même habillage que le choix du pack). --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>ComptaFlow - {{ $titre }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;background:#f5f8fd;font-family:"Public Sans",Arial,sans-serif;color:#1e293b;display:flex;flex-direction:column;align-items:center;padding:36px 16px}
        .ig-marque{display:flex;align-items:center;gap:10px;text-decoration:none;margin-bottom:26px}
        .ig-marque img{width:40px;height:40px}
        .ig-marque span{font-weight:800;font-size:17px;letter-spacing:.02em;color:#0a347d}
        .ig-carte{width:100%;max-width:560px;background:#fff;border:1px solid #e4eaf4;border-radius:18px;box-shadow:0 18px 40px -24px rgba(10,52,125,.35);overflow:hidden}
        .ig-bande{height:6px;background:linear-gradient(100deg,#1554c8,#071f4d)}
        .ig-corps{padding:32px 34px}
        .ig-etape{font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#1554c8;margin-bottom:8px}
        h1{margin:0 0 10px;font-size:24px;line-height:1.3;color:#0a347d}
        .ig-intro{margin:0 0 22px;color:#475569;line-height:1.6}
        .ig-google{display:flex;align-items:center;gap:12px;background:#f5f8fd;border:1px solid #e4eaf4;border-radius:12px;padding:10px 14px;margin-bottom:22px;font-size:14px;color:#334155}
        .ig-google img{width:34px;height:34px;border-radius:50%}
        label{display:block;font-weight:700;font-size:13px;color:#334155;margin:0 0 6px}
        .ig-champ{margin-bottom:16px}
        .ig-grille{display:grid;grid-template-columns:1fr 1fr;gap:12px}
        input,select{width:100%;padding:12px 14px;border:1px solid #d3deee;border-radius:10px;font:inherit;font-size:15px;background:#fff;color:#0f172a}
        input:focus,select:focus{outline:none;border-color:#1554c8;box-shadow:0 0 0 3px rgba(21,84,200,.12)}
        .ig-aide{font-size:12px;color:#71819a;margin-top:5px}
        .ig-erreur{font-size:13px;color:#b91c1c;margin-top:5px}
        .ig-bouton{display:inline-flex;align-items:center;justify-content:center;gap:10px;width:100%;padding:14px 20px;border:0;border-radius:999px;background:#1554c8;color:#fff;font:inherit;font-weight:700;font-size:16px;cursor:pointer;text-decoration:none;box-shadow:0 10px 20px -12px rgba(21,84,200,.8)}
        .ig-bouton:hover{background:#0f46ad}
        .ig-pied{margin-top:18px;font-size:12px;color:#71819a;text-align:center}
        .ig-pied a{color:#1554c8;font-weight:700;text-decoration:none}
        @media (max-width:520px){.ig-corps{padding:26px 20px}.ig-grille{grid-template-columns:1fr}}
    </style>
</head>
<body>
<a class="ig-marque" href="{{ route('landing.index') }}"><img src="data:image/png;base64,{{ trim(@file_get_contents(public_path('assets/img/comptaflow-logo.png.b64'))) }}" alt="Logo COMPTAFLOW"><span>COMPTAFLOW</span></a>
