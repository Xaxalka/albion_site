@extends('layouts.admin')
@php($title = 'Оружие')

@section('content')
<x-admin.head title="Оружие" :create="route('admin.weapons.create')" create-label="Добавить оружие" />
<x-admin.search :action="route('admin.weapons.index')" />
@if($weapons->isEmpty())
    <p>{{ request('q') ? 'Ничего не нашлось.' : 'Оружия пока нет. Добавьте первое.' }}</p>
@else
<div class="table-scroll">
    <table>
        <thead><tr><th>Название</th><th class="hide-small">Ветка</th><th class="hide-small">Изменено</th><th><span class="visually-hidden">Действия</span></th></tr></thead>
        <tbody>
        @foreach($weapons as $weapon)
            <tr>
                <td><a href="{{ route('weapons.show', $weapon->slug) }}">{{ $weapon->name }}</a>@if($weapon->name_ru)<div class="muted">{{ $weapon->name_ru }}</div>@endif</td>
                <td class="hide-small">{{ $weapon->weaponLine?->display_name }}</td>
                <td class="hide-small">{{ $weapon->updated_at?->format('d.m.Y') }}</td>
                <td><x-admin.row-actions :name="$weapon->name" :edit="route('admin.weapons.edit', $weapon->id)" :destroy="route('admin.weapons.destroy', $weapon->id)" /></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@include('partials.pagination', ['paginator' => $weapons])
@endif
@endsection
