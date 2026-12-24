@extends('layouts.admin')
@php($title = $activity->exists ? $activity->name : 'Новая активность')

@section('content')
<x-admin.head :title="$title" :back="route('admin.activities.index')" back-label="Активности" />
<form class="form" method="POST" action="{{ $activity->exists ? route('admin.activities.update', $activity->id) : route('admin.activities.store') }}">
    @csrf
    @if($activity->exists) @method('PUT') @endif
    <div class="form__pair">
        <x-field name="name" label="Название (англ.)" :value="$activity->name" maxlength="255" required />
        <x-field name="name_ru" label="Название (рус.)" :value="$activity->name_ru" maxlength="255" />
    </div>
    <x-field name="description" type="textarea" label="Описание (англ.)" :value="$activity->description" />
    <x-field name="description_ru" type="textarea" label="Описание (рус.)" :value="$activity->description_ru" />
    <x-field name="image" type="url" label="Ссылка на картинку" :value="$activity->image" />
    <x-field name="sort" type="number" min="0" label="Порядок" hint="Меньше число — выше в списке." :value="$activity->sort ?? 0" />
    <x-admin.save :cancel="route('admin.activities.index')" />
</form>
@endsection
