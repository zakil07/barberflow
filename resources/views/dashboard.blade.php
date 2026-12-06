@extends('layouts.app')

@section('title', 'Dashboard - BarberFlow')
@section('body-class', 'dashboard-page')

@section('content')
    <section class="dashboard-card">
        <div class="dashboard-card__content">
            <p class="dashboard-card__eyebrow">BarberFlow</p>
            <h1 class="page-title">Dashboard</h1>
            <p class="dashboard-card__description">Anda berhasil login ke BarberFlow.</p>

            <a class="primary-button dashboard-card__action" href="{{ route('appointments.create') }}">
                Buat reservasi
            </a>
        </div>
    </section>
@endsection