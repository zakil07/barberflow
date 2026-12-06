@extends('layouts.app')

@section('title', 'Tambah Layanan - BarberFlow')
@section('body-class', 'service-form-page')

@section('content')
    <section class="form-card">
        <h1 class="page-title">Tambah Layanan</h1>

        @if ($errors->any())
            <div class="error-message">
                <p>Periksa kembali data yang dimasukkan.</p>
            </div>
        @endif

        <form method="POST" action="{{ route('services.store') }}">
            @csrf

            <div class="form-group">
                <label for="nama">Nama layanan</label>
                <input
                    id="nama"
                    name="nama"
                    type="text"
                    value="{{ old('nama') }}"
                    required
                >
                @error('nama')
                    <p class="error-message">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label for="deskripsi">Deskripsi</label>
                <textarea id="deskripsi" name="deskripsi">{{ old('deskripsi') }}</textarea>
                @error('deskripsi')
                    <p class="error-message">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label for="harga">Harga</label>
                <input
                    id="harga"
                    name="harga"
                    type="number"
                    min="0"
                    step="0.01"
                    value="{{ old('harga') }}"
                    required
                >
                @error('harga')
                    <p class="error-message">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label for="durasi_menit">Durasi (menit)</label>
                <input
                    id="durasi_menit"
                    name="durasi_menit"
                    type="number"
                    min="1"
                    value="{{ old('durasi_menit') }}"
                    required
                >
                @error('durasi_menit')
                    <p class="error-message">{{ $message }}</p>
                @enderror
            </div>

            <div class="checkbox-group">
                <input
                    id="aktif"
                    name="aktif"
                    type="checkbox"
                    value="1"
                    @checked(old('aktif', true))
                >
                <label for="aktif">Layanan aktif</label>
                @error('aktif')
                    <p class="error-message">{{ $message }}</p>
                @enderror
            </div>

            <div class="service-form__actions">
                <button type="submit" class="primary-button">Simpan layanan</button>
                <a class="secondary-button" href="{{ route('services.index') }}">Batal</a>
            </div>
        </form>
    </section>
@endsection