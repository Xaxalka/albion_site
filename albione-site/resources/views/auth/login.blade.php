@extends('layouts.app')
@php($title = __('ui.auth.login_title'))

@section('content')
<header class="page-head">
    <h1>{{ __('ui.auth.login_heading') }}</h1>
    <p class="muted">{{ __('ui.auth.login_intro') }}</p>
</header>
<form class="form form--narrow" method="POST" action="{{ route('login.store') }}">
    @csrf
    <x-field name="login" :label="__('ui.auth.login_field')" autocomplete="username" required autofocus />
    <x-field name="password" type="password" :label="__('ui.auth.password')" autocomplete="current-password" required />
    <div class="actions"><button type="submit">{{ __('ui.nav.login') }}</button></div>
    <p>{{ __('ui.auth.no_account') }} <a href="{{ route('register') }}">{{ __('ui.auth.register_submit') }}</a></p>
</form>
@endsection
