@extends('layouts.admin')
@php($title = 'Ветки оружия')

@section('content')
<x-admin.head title="Ветки оружия" :create="route('admin.weapon-lines.create')" create-label="Добавить ветку" />
<x-admin.search :action="route('admin.weapon-lines.index')" />
@if($lines->isEmpty())
    <p>{{ request('q') ? 'Ничего не нашлось.' : 'Веток пока нет. Добавьте первую.' }}</p>
@else
<div class="table-scroll">
    <table>
        <thead><tr><th>Название</th><th class="num hide-small">Оружие</th><th class="num hide-small">Навыки</th><th><span class="visually-hidden">Действия</span></th></tr></thead>
        <tbody>
        @foreach($lines as $line)
            <tr>
                <td><a href="{{ route('weapon-lines.show', $line->slug) }}">{{ $line->name }}</a>@if($line->name_ru)<div class="muted">{{ $line->name_ru }}</div>@endif</td>
                <td class="num hide-small">{{ $line->weapons_count }}</td>
                <td class="num hide-small">{{ $line->skills_count }}</td>
                <td><x-admin.row-actions :name="$line->name" :edit="route('admin.weapon-lines.edit', $line->id)" :destroy="route('admin.weapon-lines.destroy', $line->id)" /></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@include('partials.pagination', ['paginator' => $lines])
@endif
@endsection
