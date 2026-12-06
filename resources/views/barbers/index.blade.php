@extends('layouts.app')

@section('title', 'Daftar Barber')
@section('body-class', 'barbers-index-page')

@section('content')
    <h1 class="page-title">Daftar Barber</h1>

    @if (session('success'))
        <p class="success-message">{{ session('success') }}</p>
    @endif

    @if (session('error'))
        <p class="error-message">{{ session('error') }}</p>
    @endif

    <p>
        <a class="primary-button" href="{{ route('barbers.create') }}">
            Tambah barber
        </a>
        <a class="secondary-button" href="{{ route('barber-invitations.create') }}">
            Undang Barber
        </a>
    </p>

    @forelse ($barbers as $barber)
        <article class="card barber-card">
            <div class="barber-info">
                <h2>{{ $barber->nama_tampilan }}</h2>

                <p>{{ $barber->bio ?: 'Belum ada deskripsi.' }}</p>
                <p class="barber-status-row">
                    Status:
                    <span class="barber-status-badge {{ $barber->aktif ? 'is-active' : 'is-inactive' }}">
                        {{ $barber->aktif ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </p>
                <p>Jumlah reservasi: {{ $barber->appointments_count }}</p>

                <div class="barber-actions">
                    <a class="secondary-button barber-action--edit" href="{{ route('barbers.edit', $barber->id) }}">
                        Edit
                    </a>

                    <form
                        method="POST"
                        action="{{ route('barbers.toggle-active', $barber->id) }}"
                        onsubmit="return confirm('Yakin ingin {{ $barber->aktif ? 'menonaktifkan' : 'mengaktifkan' }} barber ini?');"
                    >
                        @csrf
                        @method('PATCH')

                        <button
                            type="submit"
                            class="secondary-button {{ $barber->aktif ? 'barber-action--deactivate' : 'barber-action--activate' }}"
                        >
                            {{ $barber->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                    </form>

                    @if ($barber->appointments_count === 0)
                        <form
                            method="POST"
                            action="{{ route('barbers.destroy', $barber->id) }}"
                            onsubmit="return confirm('Hapus barber ini secara permanen? Tindakan ini tidak dapat dibatalkan.');"
                        >
                            @csrf
                            @method('DELETE')

                            <button type="submit" class="secondary-button barber-action--delete">
                                Hapus
                            </button>
                        </form>
                    @else
                        <button
                            type="button"
                            class="secondary-button barber-action--delete"
                            disabled
                            title="Barber yang memiliki riwayat reservasi tidak dapat dihapus."
                        >
                            Hapus
                        </button>
                        <small class="barber-actions__help">
                            Barber dengan riwayat reservasi hanya dapat dinonaktifkan.
                        </small>
                    @endif
                </div>
            </div>

            @if ($barber->foto)
                <img
                    class="barber-photo"
                    src="{{ asset('storage/' . $barber->foto) }}"
                    alt="Foto {{ $barber->nama_tampilan }}"
                >
            @else
                <div class="barber-photo-placeholder">
                    Foto belum tersedia
                </div>
            @endif
        </article>
    @empty
        <p class="empty-message">Belum ada data barber.</p>
    @endforelse

    <div class="pagination">
        {{ $barbers->links() }}
    </div>
@endsection