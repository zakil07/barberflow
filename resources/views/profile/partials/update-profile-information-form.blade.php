<section class="profile-section">
    <header>
        <h2 class="profile-section__title">
            {{ __('Profile Information') }}
        </h2>

        <p class="profile-section__description">
            {{ __("Update your account's profile information and email address.") }}
        </p>
    </header>

    @if (session('profile-error'))
        <p class="profile-validation-error" role="alert">{{ session('profile-error') }}</p>
    @endif

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="profile-form" enctype="multipart/form-data">
        @csrf
        @method('patch')

        <div class="profile-field">
            <x-input-label for="name" :value="__('Name')" class="profile-input-label" />
            <x-text-input id="name" name="name" type="text" class="profile-input" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="profile-validation-error" :messages="$errors->get('name')" />
        </div>

        <div class="profile-field">
            <x-input-label for="email" :value="__('Email')" class="profile-input-label" />
            <x-text-input id="email" name="email" type="email" class="profile-input" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="profile-validation-error" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="profile-verification">
                    <p class="profile-verification__message">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="profile-inline-button">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="profile-saved-message">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        @if ($user->isBarber())
            <div class="profile-field">
                <x-input-label for="barber_foto" value="Foto profil barber" class="profile-input-label" />

                @if ($barberProfile)
                    @if ($barberProfile->foto)
                        <img
                            class="profile-avatar"
                            src="{{ asset('storage/' . $barberProfile->foto) }}"
                            alt="Foto profil {{ $barberProfile->nama_tampilan }}"
                        >
                    @endif

                    <input
                        id="barber_foto"
                        name="barber_foto"
                        type="file"
                        class="profile-input"
                        accept="image/jpeg,image/png,image/webp"
                    >
                    <p class="profile-section__description">JPG, PNG, atau WebP; ukuran maksimal 2 MB.</p>
                    <x-input-error class="profile-validation-error" :messages="$errors->get('barber_foto')" />
                @else
                    <p class="profile-section__description">
                        Akun ini belum terhubung ke profil barber. Hubungi admin untuk menyelesaikan pemetaan profil.
                    </p>
                    <x-input-error class="profile-validation-error" :messages="$errors->get('barber_foto')" />
                @endif
            </div>
        @endif

        <div class="profile-form__actions">
            <x-primary-button class="profile-button">{{ __('Save') }}</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="profile-saved-message"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
