@php
    $p = $pagination;
    $debut = $p->total() ? $p->firstItem() : 0;
    $fin = $p->total() ? $p->lastItem() : 0;
@endphp
<div class="el-foot-info">
    Pièces <strong>{{ $debut }}–{{ $fin }}</strong> sur <strong>{{ number_format($p->total(), 0, ',', ' ') }}</strong>
    <span class="el-dot">·</span> {{ number_format($totalLignes ?? 0, 0, ',', ' ') }} lignes
</div>
@if($p->lastPage() > 1)
    <nav class="el-pager" aria-label="Pagination">
        <a class="{{ $p->onFirstPage() ? 'off' : '' }}" href="{{ $p->url(1) }}" data-page="1" title="Première page"><i class="bx bx-chevrons-left"></i></a>
        <a class="{{ $p->onFirstPage() ? 'off' : '' }}" href="{{ $p->previousPageUrl() ?? '#' }}" data-page="{{ max(1, $p->currentPage() - 1) }}" title="Page précédente"><i class="bx bx-chevron-left"></i></a>
        @foreach(range(max(1, $p->currentPage() - 2), min($p->lastPage(), $p->currentPage() + 2)) as $n)
            <a class="{{ $n === $p->currentPage() ? 'on' : '' }}" href="{{ $p->url($n) }}" data-page="{{ $n }}">{{ $n }}</a>
        @endforeach
        <a class="{{ $p->hasMorePages() ? '' : 'off' }}" href="{{ $p->nextPageUrl() ?? '#' }}" data-page="{{ min($p->lastPage(), $p->currentPage() + 1) }}" title="Page suivante"><i class="bx bx-chevron-right"></i></a>
        <a class="{{ $p->hasMorePages() ? '' : 'off' }}" href="{{ $p->url($p->lastPage()) }}" data-page="{{ $p->lastPage() }}" title="Dernière page"><i class="bx bx-chevrons-right"></i></a>
        <span class="el-pager-of">/ {{ $p->lastPage() }}</span>
    </nav>
@endif
