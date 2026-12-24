@extends('layouts.app')

@section('subnav')
<nav class="subnav" aria-label="Разделы админки">
    <div class="wrap">
        @foreach([
            'admin.weapons.index' => ['Оружие', ['admin.weapons.*', 'admin.weapon-skills.*']],
            'admin.weapon-lines.index' => ['Ветки и навыки Q/W/E', ['admin.weapon-lines.*', 'admin.line-skills.*']],
            'admin.armor-items.index' => ['Броня', ['admin.armor-items.*', 'admin.armor-skills.*']],
            'admin.activities.index' => ['Активности', ['admin.activities.*']],
        ] as $route => [$label, $patterns])
            <a href="{{ route($route) }}" @if(request()->routeIs(...$patterns)) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </div>
</nav>
@endsection
