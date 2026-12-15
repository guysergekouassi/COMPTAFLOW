{{-- Séparateur de partie. --}}
<div class="partie" id="partie-{{ \Illuminate\Support\Str::slug($nom) }}" data-partie="{{ $nom }}">{{ $nom }}@isset($sous)<small>{{ $sous }}</small>@endisset</div>
