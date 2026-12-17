@include('errors._indisponible', [
    'titreOnglet' => 'Service temporairement indisponible',
    'icone' => '⚙',
    'titre' => 'Cette page est momentanément indisponible',
    'texte' => "Notre équipe technique intervient actuellement afin de rétablir le service dans les meilleures conditions. Cette page sera de nouveau disponible très rapidement.",
    'reference' => $reference ?? null,
])
