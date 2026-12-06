<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'BarberFlow')</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="@yield('body-class')">
    <header class="site-header">
        <nav class="site-nav" x-data="{ mobileOpen: false }" aria-label="Navigasi utama">
            <div class="nav-identity">
                <a class="brand" href="{{ url('/') }}">BarberFlow</a>
                @auth
                    <span class="user-greeting">
                        Hai,
                        <strong>{{ auth()->user()->name }}</strong>
                        <span class="user-role">
                            {{ ucfirst(auth()->user()->role) }}
                        </span>
                    </span>
                @endauth
            </div>

            <button
                class="nav-toggle"
                type="button"
                aria-label="Buka atau tutup menu navigasi"
                aria-controls="primary-navigation"
                :aria-expanded="mobileOpen.toString()"
                @click="mobileOpen = !mobileOpen"
            >
                <span></span>
                <span></span>
                <span></span>
            </button>

            <div id="primary-navigation" class="nav-content" :class="{ 'is-open': mobileOpen }">
                <div class="nav-links">
                    @auth
                        @if (auth()->user()->role === 'admin')
                            <div class="nav-dropdown" x-data="{ open: false }" @click.outside="open = false">
                                <button
                                    class="nav-dropdown__toggle"
                                    type="button"
                                    aria-haspopup="true"
                                    @if (request()->routeIs('services.public', 'services.index', 'appointments.*')) aria-current="page" @endif
                                    :aria-expanded="open.toString()"
                                    @click="open = !open"
                                >
                                    Daftar <span aria-hidden="true">▾</span>
                                </button>
                                <div class="nav-dropdown__menu" x-cloak x-show="open">
                                    <a href="{{ route('services.public') }}" @if (request()->routeIs('services.public')) aria-current="page" @endif>Harga</a>
                                    <a href="{{ route('appointments.index') }}" @if (request()->routeIs('appointments.index')) aria-current="page" @endif>Reservasi</a>
                                    <a href="{{ route('appointments.create') }}" @if (request()->routeIs('appointments.create')) aria-current="page" @endif>Buat Reservasi</a>
                                </div>
                            </div>

                            <div class="nav-dropdown" x-data="{ open: false }" @click.outside="open = false">
                                <button
                                    class="nav-dropdown__toggle"
                                    type="button"
                                    aria-haspopup="true"
                                    @if (request()->routeIs('barbers.*', 'barber-accounts.*', 'services.index')) aria-current="page" @endif
                                    :aria-expanded="open.toString()"
                                    @click="open = !open"
                                >
                                    Kelola <span aria-hidden="true">▾</span>
                                </button>
                                <div class="nav-dropdown__menu" x-cloak x-show="open">
                                    <a href="{{ route('services.index') }}" @if (request()->routeIs('services.index')) aria-current="page" @endif>Kelola Layanan</a>
                                    <a href="{{ route('barbers.index') }}" @if (request()->routeIs('barbers.*')) aria-current="page" @endif>Barber</a>
                                    <a href="{{ route('barber-accounts.index') }}" @if (request()->routeIs('barber-accounts.*')) aria-current="page" @endif>Akun Barber</a>
                                </div>
                            </div>
                            <a href="{{ route('profile.edit') }}" @if (request()->routeIs('profile.*')) aria-current="page" @endif>Profil</a>
                        @else
                            <a href="{{ route('services.public') }}" @if (request()->routeIs('services.public')) aria-current="page" @endif>Daftar Harga</a>
                            <a href="{{ route('appointments.create') }}" @if (request()->routeIs('appointments.create')) aria-current="page" @endif>Buat Reservasi</a>
                            <a href="{{ route('appointments.index') }}" @if (request()->routeIs('appointments.index')) aria-current="page" @endif>Riwayat Reservasi</a>
                            <a href="{{ route('profile.edit') }}" @if (request()->routeIs('profile.*')) aria-current="page" @endif>Profil</a>
                        @endif

                        <form class="nav-logout" method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="secondary-button">Logout</button>
                        </form>
                    @else
                        @unless (request()->routeIs('login', 'register'))
                            <a href="{{ route('services.public') }}" @if (request()->routeIs('services.public')) aria-current="page" @endif>Daftar Harga</a>
                        @endunless
                        <a href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif>Login</a>
                        <a href="{{ route('register') }}" @if (request()->routeIs('register')) aria-current="page" @endif>Register</a>
                    @endauth
                </div>
            </div>
        </nav>
    </header>

    <main class="container">
        @yield('content')
    </main>
</body>
</html>