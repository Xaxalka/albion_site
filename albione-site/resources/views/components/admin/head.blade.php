@props(['title', 'back' => null, 'backLabel' => null, 'create' => null, 'createLabel' => null, 'public' => null])
<header class="page-head">
    @if($back)<p><a href="{{ $back }}">{{ $backLabel }}</a></p>@endif
    <div class="page-head__row">
        <h1>{{ $title }}</h1>
        @if($create)<a class="btn" href="{{ $create }}">{{ $createLabel }}</a>@endif
        @if($public)<a href="{{ $public }}">Открыть на сайте</a>@endif
    </div>
</header>
