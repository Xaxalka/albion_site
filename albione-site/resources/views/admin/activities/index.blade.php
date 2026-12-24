@extends('layouts.admin')
@php($title = 'Активности')

@section('content')
<x-admin.head title="Активности" :create="route('admin.activities.create')" create-label="Добавить активность" />
@if($activities->isEmpty())
    <p>Активностей пока нет. Добавьте первую.</p>
@else
<div class="table-scroll">
    <table>
        <thead><tr><th>Название</th><th class="num hide-small">Порядок</th><th><span class="visually-hidden">Действия</span></th></tr></thead>
        <tbody>
        @foreach($activities as $activity)
            <tr>
                <td>{{ $activity->name }}@if($activity->name_ru)<div class="muted">{{ $activity->name_ru }}</div>@endif</td>
                <td class="num hide-small">{{ $activity->sort }}</td>
                <td><x-admin.row-actions :name="$activity->name" :edit="route('admin.activities.edit', $activity->id)" :destroy="route('admin.activities.destroy', $activity->id)" /></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endif
@endsection
