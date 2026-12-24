@extends('layouts.admin')
@php($title = $weapon->name)

@section('content')
<x-admin.head :title="$title" :back="route('admin.weapons.index')" back-label="Оружие" :public="route('weapons.show', $weapon->slug)" />
@include('admin.weapons.form', ['weapon' => $weapon])
@endsection
