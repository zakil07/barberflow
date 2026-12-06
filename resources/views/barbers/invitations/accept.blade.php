@extends('layouts.app')

@section('title', 'Terima Undangan Barber - BarberFlow')
@section('body-class', 'auth-page')

@section('content')
    <section class="auth-card">
        @if (! $invitation)
            <h1 class="page-title">Undangan tidak tersedia</h1>
            <p class="error-message">{{ $errors->first('invitation', $invalidMessage) }}</p>
        @else
            <h1 class="page-title">Lengkapi akun barber</h1>
            <p>Undangan untuk {{ $invitation->email }} berlaku sampai {{ $invitation->expires_at->toDayDateTimeString() }}.</p>

            @if ($errors->has('invitation'))
                <p class="error-message">{{ $errors->first('invitation') }}</p>
            @endif

            <form method="POST" action="{{ route('barber-invitations.complete', request()->route('token')) }}">
                @csrf

                <div class="form-group">
                    <label for="name">Nama akun</label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name', $invitation->name) }}"
                        maxlength="255"
                        required
                        autocomplete="name"
                    >
                    @error('name')
                        <p class="error-message">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="nama_tampilan">Nama tampilan barber</label>
                    <input
                        id="nama_tampilan"
                        name="nama_tampilan"
                        type="text"
                        value="{{ old('nama_tampilan', $invitation->name) }}"
                        maxlength="100"
                        required
                    >
                    @error('nama_tampilan')
                        <p class="error-message">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="bio">Deskripsi (opsional)</label>
                    <textarea id="bio" name="bio" maxlength="5000">{{ old('bio') }}</textarea>
                    @error('bio')
                        <p class="error-message">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password">Kata sandi</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="new-password"
                    >
                    @error('password')
                        <p class="error-message">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password_confirmation">Konfirmasi kata sandi</label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        required
                        autocomplete="new-password"
                    >
                </div>

                <button class="primary-button" type="submit">Buat akun barber</button>
            </form>
        @endif
    </section>
@endsection
