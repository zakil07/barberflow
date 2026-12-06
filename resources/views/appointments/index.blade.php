@extends('layouts.app')

@section('title', 'Daftar Reservasi')
@section('body-class', 'appointments-index-page')

@section('content')
    <div class="appointments-index__header">
        <div>
            <p class="appointments-index__eyebrow">BARBERFLOW</p>
            <h1 class="page-title">Daftar Reservasi</h1>
        </div>

        @if (auth()->user()->role !== 'admin')
            <a class="primary-button" href="{{ route('appointments.create') }}">
                Buat reservasi
            </a>
        @endif
    </div>

    @if (session('success'))
        <p class="success-message">{{ session('success') }}</p>
    @endif

    @if (session('error'))
        <p class="error-message">{{ session('error') }}</p>
    @endif

    @if ($errors->any())
        <div class="error-message">
            <p>Periksa kembali filter yang dimasukkan:</p>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="appointment-filter" aria-labelledby="filter-title">
        <div class="appointment-filter__header">
            <div>
                <span class="appointment-filter__eyebrow">PENCARIAN</span>
                <h2 id="filter-title">Filter Reservasi</h2>
                <p>Gunakan satu atau beberapa pilihan untuk menemukan reservasi.</p>
            </div>
        </div>

        <form
            class="appointment-filter__form"
            method="GET"
            action="{{ route('appointments.index') }}"
        >
            <div class="appointment-filter__grid">
                <div class="filter-field">
                    <label for="from_date">Dari tanggal</label>
                    <input
                        id="from_date"
                        type="date"
                        name="from_date"
                        value="{{ request('from_date') }}"
                    >
                </div>

                <div class="filter-field">
                    <label for="to_date">Sampai tanggal</label>
                    <input
                        id="to_date"
                        type="date"
                        name="to_date"
                        value="{{ request('to_date') }}"
                    >
                </div>

                <div class="filter-field">
                    <label for="status">Status reservasi</label>
                    <select id="status" name="status">
                        <option value="">Semua status</option>
                        @foreach (\App\Models\Appointment::STATUSES as $status)
                            <option
                                value="{{ $status }}"
                                @selected(request('status') === $status)
                            >
                                {{ ucfirst($status) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-field">
                    <label for="barber_id">Barber</label>
                    <select id="barber_id" name="barber_id">
                        <option value="">Semua barber</option>
                        @foreach ($barbers as $barber)
                            <option
                                value="{{ $barber->id }}"
                                @selected((string) request('barber_id') === (string) $barber->id)
                            >
                                {{ $barber->nama_tampilan }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-field">
                    <label for="service_id">Layanan</label>
                    <select id="service_id" name="service_id">
                        <option value="">Semua layanan</option>
                        @foreach ($services as $service)
                            <option
                                value="{{ $service->id }}"
                                @selected((string) request('service_id') === (string) $service->id)
                            >
                                {{ $service->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if (auth()->user()->role === 'admin')
                    <div class="filter-field">
                        <label for="customer">Nama customer</label>
                        <input
                            id="customer"
                            type="search"
                            name="customer"
                            value="{{ request('customer') }}"
                            placeholder="Cari nama customer"
                            maxlength="100"
                        >
                    </div>
                @endif
            </div>

            <div class="appointment-filter__actions">
                <button type="submit" class="filter-submit">
                    Terapkan Filter
                </button>

                <a
                    class="filter-reset"
                    href="{{ route('appointments.index') }}"
                >
                    Reset Filter
                </a>
            </div>
        </form>
    </section>

    @forelse ($appointments as $appointment)
        @php
            $rescheduleField = 'tanggal_mulai_' . $appointment->id;
        @endphp

        <article class="card appointment-card">
            <div class="appointment-card__content">
                <h2>Reservasi #{{ $appointment->id }}</h2>

                <p>Customer: {{ $appointment->customer?->name ?? 'Tidak diketahui' }}</p>
                <p>Layanan: {{ $appointment->service?->nama ?? 'Tidak diketahui' }}</p>
                <p>Mulai: {{ $appointment->tanggal_mulai?->format('d-m-Y H:i') }}</p>
                <p>Selesai: {{ $appointment->tanggal_selesai?->format('d-m-Y H:i') }}</p>
                <p>Catatan: {{ $appointment->catatan ?: '—' }}</p>
                <p class="appointment-card__status">
                    Status saat ini:
                    <span class="appointment-status appointment-status--{{ $appointment->status }}">
                        {{ ucfirst($appointment->status) }}
                    </span>
                </p>

                @if (auth()->user()->role === 'admin')
                    <form
                        method="POST"
                        action="{{ route('appointments.update', $appointment->id) }}"
                        class="appointment-card__action-form appointment-card__status-form"
                    >
                        @csrf
                        @method('PUT')

                        <div class="appointment-card__form-field">
                            <label for="status-{{ $appointment->id }}">Ubah status</label>
                            <select id="status-{{ $appointment->id }}" name="status" required>
                                @foreach (\App\Models\Appointment::STATUSES as $status)
                                    <option
                                        value="{{ $status }}"
                                        @selected($appointment->status === $status)
                                    >
                                        {{ ucfirst($status) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <button type="submit" class="secondary-button">
                            Simpan status
                        </button>
                    </form>
                @endif

                @if (
                    in_array($appointment->status, ['pending', 'confirmed'], true)
                    && (
                        auth()->user()->role === 'admin'
                        || (int) $appointment->customer_id === (int) auth()->id()
                    )
                )
                    <form
                        method="POST"
                        action="{{ route('appointments.reschedule', $appointment->id) }}"
                        class="appointment-card__action-form appointment-card__reschedule-form"
                    >
                        @csrf
                        @method('PATCH')

                        <div class="appointment-card__form-field">
                            <label for="{{ $rescheduleField }}">Jadwal baru</label>
                            <input
                                id="{{ $rescheduleField }}"
                                type="datetime-local"
                                name="{{ $rescheduleField }}"
                                value="{{ old(
                                    $rescheduleField,
                                    $appointment->tanggal_mulai?->format('Y-m-d\TH:i')
                                ) }}"
                                min="{{ now()->format('Y-m-d\TH:i') }}"
                                required
                            >

                            @error($rescheduleField)
                                <p class="error-message">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit" class="secondary-button">
                            Jadwalkan ulang
                        </button>
                    </form>

                    <form
                        method="POST"
                        action="{{ route('appointments.cancel', $appointment->id) }}"
                        class="appointment-card__action-form appointment-card__simple-action"
                        onsubmit="return confirm('Yakin ingin membatalkan reservasi ini?');"
                    >
                        @csrf
                        @method('PATCH')

                        <button type="submit" class="secondary-button">
                            Batalkan reservasi
                        </button>
                    </form>
                @endif

                @if (
                    auth()->user()->role === 'admin'
                    && in_array($appointment->status, ['completed', 'cancelled'], true)
                )
                    <form
                        method="POST"
                        action="{{ route('appointments.destroy', $appointment->id) }}"
                        class="appointment-card__action-form appointment-card__simple-action"
                        onsubmit="return confirm('Hapus riwayat reservasi ini secara permanen? Tindakan ini tidak dapat dibatalkan.');"
                    >
                        @csrf
                        @method('DELETE')

                        <button type="submit" class="secondary-button">
                            Hapus reservasi
                        </button>
                    </form>
                @endif
            </div>

            <aside class="appointment-card__barber">
                @if ($appointment->barber?->foto)
                    <img
                        class="appointment-card__barber-photo"
                        src="{{ asset('storage/' . $appointment->barber->foto) }}"
                        alt="Foto {{ $appointment->barber->nama_tampilan }}"
                        loading="lazy"
                    >
                @else
                    <div class="appointment-card__barber-placeholder">
                        Foto belum tersedia
                    </div>
                @endif

                <span class="appointment-card__barber-label">Barber</span>
                <strong>
                    {{ $appointment->barber?->nama_tampilan ?? 'Tidak diketahui' }}
                </strong>
            </aside>
        </article>
    @empty
        <p class="empty-message">Tidak ada reservasi yang cocok dengan filter.</p>
    @endforelse

    <div class="pagination">
        {{ $appointments->links() }}
    </div>
@endsection