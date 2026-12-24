@extends('layouts.admin')
@php($title = 'Новое оружие')

@section('content')
<x-admin.head :title="$title" :back="route('admin.weapons.index')" back-label="Оружие" />
@include('admin.weapons.form', ['weapon' => new \App\Models\Weapon])
@endsection
