@if($paginator->hasPages())
    <nav class="filter" aria-label="{{ __('ui.pagination.label') }}">
        @if($paginator->previousPageUrl())<a rel="prev" href="{{ $paginator->previousPageUrl() }}">{{ __('ui.pagination.previous') }}</a>@endif
        @foreach($paginator->onEachSide(1)->linkCollection()->slice(1, -1) as $link)
            @if($link['url'] === null)
                <span>…</span>
            @else
                <a href="{{ $link['url'] }}" @if($link['active']) aria-current="page" @endif>{{ $link['label'] }}</a>
            @endif
        @endforeach
        @if($paginator->nextPageUrl())<a rel="next" href="{{ $paginator->nextPageUrl() }}">{{ __('ui.pagination.next') }}</a>@endif
    </nav>
@endif
