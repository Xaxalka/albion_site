@extends('layouts.admin')
@php($title = 'Новый навык')

@section('content')
<x-admin.head :title="$title" :back="route('admin.armor-items.edit', $armor->id)" :back-label="$armor->name" />
@include('admin.armor-skills.form')
@endsection
