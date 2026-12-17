@extends('layouts.landing')
@section('title', 'Change Password - My Leader Kenya')
@push('styles')@include('account.partials.news-styles')@endpush
@section('content')
<div class="flag-stripe"></div>@include('components.frontend-nav')
<main class="news-account-shell"><div class="news-account-layout">
@include('components.my-account-sidebar')
<section class="news-account-content">
<p class="news-kicker">My Account</p><h1 class="news-title">Change password</h1><p class="news-subtitle">Enter your current password, then choose a new one.</p>
@include('account.password._form')
</section></div></main>
@endsection
