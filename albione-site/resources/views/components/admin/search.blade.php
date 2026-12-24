@props(['action'])
<form class="big-search" style="margin:0;" method="GET" action="{{ $action }}" role="search">
    <input type="search" name="q" value="{{ request('q') }}" aria-label="Поиск по названию" placeholder="Название или адрес">
    <button type="submit">Найти</button>
    @if(request('q'))<a class="btn btn--quiet" href="{{ $action }}">Сбросить</a>@endif
</form>
