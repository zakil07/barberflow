@extends('layouts.app')

@section('title', 'Undang Barber - BarberFlow')

@section('content')
    <section class="form-card">
        <h1 class="page-title">Undang Barber</h1>
        <p>Undangan berlaku selama 72 jam. Email yang sudah memiliki akun tidak dapat diundang melalui alur ini.</p>

        <form method="POST" action="{{ route('barber-invitations.store') }}">
            @csrf

            <div class="form-group">
                <label for="name">Nama calon barber</label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name') }}"
                    maxlength="255"
                    required
                    autocomplete="name"
                >
                @error('name')
                    <p class="error-message">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label for="email">Email calon barber</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    maxlength="255"
                    required
                    autocomplete="email"
                >
                @error('email')
                    <p class="error-message">{{ $message }}</p>
                @enderror
            </div>

            <div class="barber-form__actions">
                <button class="primary-button" type="submit">Kirim undangan</button>
                <a class="secondary-button" href="{{ route('barbers.index') }}">Batal</a>
            </div>
        </form>
    </section>
@endsection
