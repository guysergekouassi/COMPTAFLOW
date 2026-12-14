{{-- Options « poste de trésorerie » de la page des lignes non affectées. --}}
<option value="">Choisir un poste…</option>
@foreach ($postes as $p)
    <option value="{{ $p->id }}" data-nom="{{ $p->name }}" data-categorie="{{ $p->category_id ?? $categories->first()?->id }}">{{ $p->name }}@if($p->category) · {{ \Illuminate\Support\Str::limit($p->category->name, 28) }}@endif</option>
@endforeach
@if ($categories->isNotEmpty())
    <option value="__nouveau">+ Nouveau poste…</option>
@endif
