@extends('layouts.landing')
@section('title', 'Change Password - My Leader Kenya')
@push('styles')
@include('account.partials.news-styles')
<style>.news-account-layout{grid-template-columns:280px minmax(0,1fr)}@media(max-width:900px){.news-account-layout{grid-template-columns:1fr}}</style>
@endpush
@section('content')
<div class="flag-stripe"></div>@include('components.frontend-nav')
<main class="news-account-shell"><div class="news-account-layout">
@include('components.aspirant-sidebar')
<section class="news-account-content">
<p class="news-kicker">Aspirant Dashboard</p><h1 class="news-title">Change password</h1><p class="news-subtitle">Enter your current password, then choose a new one for your dashboard login.</p>
@include('account.password._form')
</section></div></main>
@endsection
