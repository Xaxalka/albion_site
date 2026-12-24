@extends('layouts.admin')
@php($title = 'Броня')

@section('content')
<x-admin.head title="Броня" :create="route('admin.armor-items.create')" create-label="Добавить броню" />
<x-admin.search :action="route('admin.armor-items.index')" />
@if($items->isEmpty())
    <p>{{ request('q') ? 'Ничего не нашлось.' : 'Брони пока нет. Добавьте первую.' }}</p>
@else
<div class="table-scroll">
    <table>
        <thead><tr><th>Название</th><th class="hide-small">Материал</th><th class="hide-small">Слот</th><th class="hide-small">Изменено</th><th><span class="visually-hidden">Действия</span></th></tr></thead>
        <tbody>
        @foreach($items as $item)
            <tr>
                <td><a href="{{ route('armor.show', $item->slug) }}">{{ $item->name }}</a>@if($item->name_ru)<div class="muted">{{ $item->name_ru }}</div>@endif</td>
                <td class="hide-small">{{ \App\Models\ArmorItem::materialLabel($item->material) }}</td>
                <td class="hide-small">{{ \App\Models\ArmorItem::slotLabel($item->slot) }}</td>
                <td class="hide-small">{{ $item->updated_at?->format('d.m.Y') }}</td>
                <td><x-admin.row-actions :name="$item->name" :edit="route('admin.armor-items.edit', $item->id)" :destroy="route('admin.armor-items.destroy', $item->id)" /></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@include('partials.pagination', ['paginator' => $items])
@endif
@endsection
