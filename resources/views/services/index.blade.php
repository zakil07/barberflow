@extends('layouts.app')

@section('title', 'Daftar Layanan')
@section('body-class', 'services-index-page')

@section('content')
    <h1 class="page-title">Daftar Layanan</h1>

    @if (session('success'))
        <p class="success-message">{{ session('success') }}</p>
    @endif

    @if (session('error'))
        <p class="error-message">{{ session('error') }}</p>
    @endif

    <p>
        <a class="primary-button" href="{{ route('services.create') }}">
            Tambah layanan
        </a>
    </p>

    @if ($services->isEmpty())
        <p class="empty-message">Belum ada layanan.</p>
    @else
        <div class="card-grid">
            @foreach ($services as $service)
                <article class="card">
                    <h2>{{ $service->nama }}</h2>
                    <p>{{ $service->deskripsi ?? 'Tidak ada deskripsi.' }}</p>
                    <p>{{ $service->durasi_menit }} menit</p>
                    <p>
                        <strong>Rp {{ number_format($service->harga, 0, ',', '.') }}</strong>
                    </p>
                    <p>Status: {{ $service->aktif ? 'Aktif' : 'Tidak aktif' }}</p>
                    <p>Jumlah reservasi: {{ $service->appointments_count }}</p>

                    <div class="service-card__actions">
                        <a
                            class="secondary-button"
                            href="{{ route('services.edit', $service->id) }}"
                        >
                            Edit
                        </a>

                        <form
                            method="POST"
                            action="{{ route('services.toggle-active', $service->id) }}"
                            onsubmit="return confirm('Yakin ingin {{ $service->aktif ? 'menonaktifkan' : 'mengaktifkan' }} layanan ini?');"
                        >
                            @csrf
                            @method('PATCH')

                            <button type="submit" class="secondary-button">
                                {{ $service->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </form>

                        @if ($service->appointments_count === 0)
                            <form
                                method="POST"
                                action="{{ route('services.destroy', $service->id) }}"
                                onsubmit="return confirm('Hapus layanan ini secara permanen? Tindakan ini tidak dapat dibatalkan.');"
                            >
                                @csrf
                                @method('DELETE')

                                <button type="submit" class="secondary-button">
                                    Hapus
                                </button>
                            </form>
                        @else
                            <button
                                type="button"
                                class="secondary-button"
                                disabled
                                title="Layanan yang memiliki riwayat reservasi tidak dapat dihapus."
                            >
                                Hapus
                            </button>
                            <small class="service-card__actions-help">
                                Layanan dengan riwayat reservasi hanya dapat dinonaktifkan.
                            </small>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        <div class="pagination">
            {{ $services->links() }}
        </div>
    @endif
@endsection