<section class="profile-section">
    <header>
        <h2 class="profile-section__title">
            {{ __('Delete Account') }}
        </h2>

        <p class="profile-section__description">
            {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.') }}
        </p>
    </header>

    <x-danger-button
        class="profile-danger-button"
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >{{ __('Delete Account') }}</x-danger-button>

    <div class="profile-delete-modal">
        <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
            <form method="post" action="{{ route('profile.destroy') }}" class="profile-delete-form">
                @csrf
                @method('delete')

                <h2 class="profile-section__title">
                    {{ __('Are you sure you want to delete your account?') }}
                </h2>

                <p class="profile-section__description">
                    {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
                </p>

                <div class="profile-field">
                    <x-input-label for="password" value="{{ __('Password') }}" class="profile-input-label" />

                    <x-text-input
                        id="password"
                        name="password"
                        type="password"
                        class="profile-input"
                        placeholder="{{ __('Password') }}"
                    />

                    <x-input-error :messages="$errors->userDeletion->get('password')" class="profile-validation-error" />
                </div>

                <div class="profile-delete-actions">
                    <x-secondary-button class="profile-cancel-button" x-on:click="$dispatch('close')">
                        {{ __('Cancel') }}
                    </x-secondary-button>

                    <x-danger-button class="profile-danger-button">
                        {{ __('Delete Account') }}
                    </x-danger-button>
                </div>
            </form>
        </x-modal>
    </div>
</section>
