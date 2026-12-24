@if($paginator->hasPages())
    <nav class="tags" aria-label="{{ __('ui.pagination.label') }}">
        @if($paginator->previousPageUrl())
            <a class="btn" rel="prev" href="{{ $paginator->previousPageUrl() }}" aria-label="{{ __('ui.pagination.previous') }}">←</a>
        @endif
        @foreach($paginator->linkCollection()->slice(1, -1) as $link)
            @if($link['url'] === null)
                <span class="chip">…</span>
            @elseif($link['active'])
                <span class="btn" aria-current="page" style="border-color:var(--gold-strong);">{{ $link['label'] }}</span>
            @else
                <a class="btn" href="{{ $link['url'] }}">{{ $link['label'] }}</a>
            @endif
        @endforeach
        @if($paginator->nextPageUrl())
            <a class="btn" rel="next" href="{{ $paginator->nextPageUrl() }}" aria-label="{{ __('ui.pagination.next') }}">→</a>
        @endif
    </nav>
@endif
