@extends('layouts.app')

@section('title', 'Login - BarberFlow')
@section('body-class', 'auth-page')

@section('content')
    <section class="auth-card">
        <h1 class="page-title">Login</h1>

        @if (session('status'))
            <p class="success-message">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <div class="form-group">
                <label for="email">Email</label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="username"
                >
                @error('email')
                    <p class="error-message">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                >
                @error('password')
                    <p class="error-message">{{ $message }}</p>
                @enderror
            </div>

            <div class="checkbox-group">
                <input id="remember" type="checkbox" name="remember">
                <label for="remember">Ingat saya</label>
            </div>

            <button type="submit" class="primary-button">Login</button>
        </form>

        <p class="auth-footer">
            Belum punya akun?
            <a href="{{ route('register') }}">Daftar di sini</a>
        </p>
    </section>
@endsection