@extends('layouts.app')

@section('title', 'Layanan dan Harga')
@section('body-class', 'public-pricelist-page')

@section('content')
    <section class="public-pricelist">
        <header class="public-pricelist__header">
            <span class="public-pricelist__eyebrow">BARBERFLOW</span>
            <h1>Service &amp; Pricelist</h1>
            <p>Pilih perawatan yang sesuai dengan kebutuhan Anda.</p>
        </header>

        @if ($services->isEmpty())
            <p class="empty-message">Belum ada layanan yang tersedia.</p>
        @else
            <div class="public-pricelist__grid">
                @foreach ($services as $service)
                    <article class="public-service-card">
                        <div class="public-service-card__header">
                            <h2>{{ $service->nama }}</h2>

                            <span class="public-service-card__price">
                                Rp {{ number_format($service->harga, 0, ',', '.') }}
                            </span>
                        </div>

                        <p class="public-service-card__description">
                            {{ $service->deskripsi ?: 'Informasi layanan akan segera tersedia.' }}
                        </p>

                        <div class="public-service-card__footer">
                            <span>{{ $service->durasi_menit }} menit</span>

                            @auth
                                <a
                                    class="public-service-card__button"
                                    href="{{ route('appointments.create', ['service_id' => $service->id]) }}"
                                >
                                    Pilih layanan
                                </a>
                            @endauth
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        @guest
            <div class="public-pricelist__action">
                <a class="primary-button" href="{{ route('login') }}">
                    Login untuk reservasi
                </a>
            </div>
        @endguest
    </section>
@endsection