@extends('layouts.app')

@section('title', 'Profil - BarberFlow')
@section('body-class', 'profile-page')

@section('content')
    <div class="profile-page__wrap">
        <h1 class="page-title">{{ __('Profile') }}</h1>

        <div class="profile-page__grid">
            <article class="profile-panel">
                @include('profile.partials.update-profile-information-form')
            </article>

            <article class="profile-panel">
                @include('profile.partials.update-password-form')
            </article>

            <article class="profile-panel">
                @include('profile.partials.delete-user-form')
            </article>
        </div>
    </div>
@endsection
