@extends('layouts.app')

@section('title', 'Edit Barber - BarberFlow')
@section('body-class', 'barber-form-page')

@section('content')
    <section class="form-card">
        <h1 class="page-title">Edit Barber</h1>

        @if ($errors->any())
            <div class="error-message">
                <p>Data belum dapat disimpan. Periksa pesan di bawah ini:</p>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('barbers.update', $barber->id) }}"
            enctype="multipart/form-data"
        >
            @csrf
            @method('PUT')

            <div class="form-group">
                <label for="user_id">Akun pengguna barber</label>
                <select id="user_id" name="user_id" required>
                    <option value="">-- Pilih akun barber --</option>
                    @foreach ($barberUsers as $barberUser)
                        <option
                            value="{{ $barberUser->id }}"
                            @selected((string) old('user_id', $barber->user_id) === (string) $barberUser->id)
                        >
                            {{ $barberUser->name }} (akun #{{ $barberUser->id }})
                        </option>
                    @endforeach
                </select>
                @error('user_id')
                    <p class="error-message">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label for="nama_tampilan">Nama barber</label>
                <input
                    id="nama_tampilan"
                    name="nama_tampilan"
                    type="text"
                    value="{{ old('nama_tampilan', $barber->nama_tampilan) }}"
                    required
                >
                @error('nama_tampilan')
                    <p class="error-message">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label for="bio">Deskripsi</label>
                <textarea id="bio" name="bio">{{ old('bio', $barber->bio) }}</textarea>
                @error('bio')
                    <p class="error-message">{{ $message }}</p>
                @enderror
            </div>

            @if ($barber->foto)
                <div class="form-group">
                    <label>Foto saat ini</label>
                    <img
                        class="barber-form__current-photo"
                        src="{{ asset('storage/' . $barber->foto) }}"
                        alt="Foto {{ $barber->nama_tampilan }}"
                    >
                </div>
            @endif

            <div class="form-group">
                <label for="foto">Unggah foto baru (opsional)</label>
                <input
                    id="foto"
                    name="foto"
                    type="file"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                >
                <small>Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.</small>
                @error('foto')
                    <p class="error-message">{{ $message }}</p>
                @enderror
            </div>

            <div class="checkbox-group">
                <input
                    id="aktif"
                    name="aktif"
                    type="checkbox"
                    value="1"
                    @checked(old('aktif', $barber->aktif))
                >
                <label for="aktif">Barber aktif</label>
                @error('aktif')
                    <p class="error-message">{{ $message }}</p>
                @enderror
            </div>

            <div class="barber-form__actions">
                <button type="submit" class="primary-button">Simpan Perubahan</button>
                <a class="secondary-button" href="{{ route('barbers.index') }}">Batal</a>
            </div>
        </form>
    </section>
@endsection