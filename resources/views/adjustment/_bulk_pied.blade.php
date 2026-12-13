<span class="be-info">Lignes <strong>{{ $entries->total() ? $entries->firstItem() : 0 }}–{{ $entries->total() ? $entries->lastItem() : 0 }}</strong> sur <strong id="beCount">{{ number_format($entries->total(), 0, ',', ' ') }}</strong></span>
@if($entries->lastPage() > 1)
    <nav class="be-pager">
        <a class="{{ $entries->onFirstPage() ? 'off' : '' }}" href="#" data-page="{{ max(1, $entries->currentPage() - 1) }}" title="Page précédente"><i class="bx bx-chevron-left"></i></a>
        @foreach(range(max(1, $entries->currentPage() - 2), min($entries->lastPage(), $entries->currentPage() + 2)) as $n)
            <a class="{{ $n === $entries->currentPage() ? 'on' : '' }}" href="#" data-page="{{ $n }}">{{ $n }}</a>
        @endforeach
        <a class="{{ $entries->hasMorePages() ? '' : 'off' }}" href="#" data-page="{{ min($entries->lastPage(), $entries->currentPage() + 1) }}" title="Page suivante"><i class="bx bx-chevron-right"></i></a>
        <span class="be-info">/ {{ $entries->lastPage() }}</span>
    </nav>
@endif
