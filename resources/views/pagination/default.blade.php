@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-4 text-sm text-gray-600" aria-label="Stranice">
        <p>Prikazano {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} od {{ $paginator->total() }}</p>

        <div class="flex items-center gap-4">
            @if ($paginator->onFirstPage())
                <span class="text-gray-400">Prethodna</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="text-indigo-600 hover:text-indigo-900">Prethodna</a>
            @endif

            <span>Strana {{ $paginator->currentPage() }} od {{ $paginator->lastPage() }}</span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="text-indigo-600 hover:text-indigo-900">Sledeća</a>
            @else
                <span class="text-gray-400">Sledeća</span>
            @endif
        </div>
    </nav>
@endif
