@extends('layouts.app')
@php($title = __('ui.auth.register_title'))

@section('content')
<header class="page-head">
    <h1>{{ __('ui.auth.register_heading') }}</h1>
    <p class="muted">{{ __('ui.auth.register_intro') }}</p>
</header>
<form class="form form--narrow" method="POST" action="{{ route('register.store') }}">
    @csrf
    <x-field name="name" :label="__('ui.auth.name')" autocomplete="nickname" required />
    <x-field name="email" type="email" :label="__('ui.auth.email')" autocomplete="email" required />
    <x-field name="password" type="password" :label="__('ui.auth.password')" :hint="__('ui.auth.password_hint')" autocomplete="new-password" minlength="8" required />
    <x-field name="password_confirmation" type="password" :label="__('ui.auth.password_confirmation')" autocomplete="new-password" required />
    <div class="actions"><button type="submit">{{ __('ui.auth.register_submit') }}</button></div>
    <p>{{ __('ui.auth.has_account') }} <a href="{{ route('login') }}">{{ __('ui.nav.login') }}</a></p>
</form>
@endsection
