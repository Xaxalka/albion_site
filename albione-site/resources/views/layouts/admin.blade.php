@extends('layouts.app')

@section('subnav')
<p class="nav__label" id="admin-nav">Админка</p>
<nav class="nav" aria-labelledby="admin-nav">
        @foreach([
            'admin.weapons.index' => ['Оружие', ['admin.weapons.*', 'admin.weapon-skills.*']],
            'admin.weapon-lines.index' => ['Ветки и навыки Q/W/E', ['admin.weapon-lines.*', 'admin.line-skills.*']],
            'admin.armor-items.index' => ['Броня', ['admin.armor-items.*', 'admin.armor-skills.*']],
            'admin.activities.index' => ['Активности', ['admin.activities.*']],
        ] as $route => [$label, $patterns])
            <a href="{{ route($route) }}" @if(request()->routeIs(...$patterns)) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
</nav>
@endsection
