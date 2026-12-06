@extends('layouts.app')

@section('title', 'Akun Barber - BarberFlow')

@section('content')
    <h1 class="page-title">Akun Barber</h1>
    <p>Pilih akun customer yang sudah terdaftar untuk menetapkan role barber. Setelah itu, hubungkan akun tersebut ke profil barber melalui form profil barber.</p>

    @if (session('success'))
        <p class="success-message">{{ session('success') }}</p>
    @endif

    @forelse ($users as $user)
        <article class="card">
            <h2>{{ $user->name }}</h2>
            <p>{{ $user->email }}</p>
            <p>Role saat ini: {{ ucfirst($user->role) }}</p>

            @if ($user->role === 'customer')
                <form method="POST" action="{{ route('barber-accounts.promote', $user) }}">
                    @csrf
                    @method('PATCH')
                    <button class="primary-button" type="submit">
                        Tetapkan sebagai barber
                    </button>
                </form>
            @else
                <p>Akun barber. Hubungkan ke profil yang benar melalui form profil barber.</p>
            @endif
        </article>
    @empty
        <p class="empty-message">Belum ada akun customer atau barber.</p>
    @endforelse

    <div class="pagination">
        {{ $users->links() }}
    </div>
@endsection
