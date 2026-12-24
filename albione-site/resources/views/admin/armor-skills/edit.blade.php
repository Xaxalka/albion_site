@extends('layouts.admin')
@php($title = $skill->name)

@section('content')
<x-admin.head :title="$title" :back="route('admin.armor-items.edit', $armor->id)" :back-label="$armor->name" />
@include('admin.armor-skills.form')
<x-media-manager :skillable="$skill" skillable-type="armor-skill" />
@endsection
