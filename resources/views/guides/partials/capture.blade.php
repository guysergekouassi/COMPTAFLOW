{{-- Capture réelle de l'application (public/assets/guide/images/{img}.webp), avec sa légende. --}}
@php
    $fichierCapture = public_path('assets/guide/images/' . $img . '.webp');
    $tailleCapture = is_file($fichierCapture) ? @getimagesize($fichierCapture) : null;
@endphp
<figure class="shot {{ $classe ?? '' }}">
    <div class="bar"><b></b><b></b><b></b><span>{{ $titre }}</span></div>
    @if(!empty($pdf))
        <img src="{{ $image($img . '.webp') }}" alt="{{ $titre }}" @if($tailleCapture) width="{{ $tailleCapture[0] }}" height="{{ $tailleCapture[1] }}" @endif>
    @else
        <a class="zoom" href="{{ $image($img . '.webp') }}" target="_blank" rel="noopener" title="Agrandir la capture">
            <img src="{{ $image($img . '.webp') }}" alt="{{ $titre }}" loading="lazy" @if($tailleCapture) width="{{ $tailleCapture[0] }}" height="{{ $tailleCapture[1] }}" @endif>
        </a>
    @endif
    @isset($legende)<figcaption>{!! $legende !!}</figcaption>@endisset
</figure>
