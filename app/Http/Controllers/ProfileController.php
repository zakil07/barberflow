<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use LogicException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('profile.edit', [
            'user' => $user,
            'barberProfile' => $user->isBarber() ? $user->barberProfile : null,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        unset($validated['barber_foto']);

        $barberProfile = null;
        $newPhotoPath = null;
        $oldPhotoPath = null;

        if ($request->hasFile('barber_foto')) {
            $barberProfile = $user->barberProfile;

            if (! $barberProfile) {
                throw ValidationException::withMessages([
                    'barber_foto' => 'Akun barber ini belum terhubung ke profil barber.',
                ]);
            }

            $newPhotoPath = $request->file('barber_foto')->store('barbers', 'public');

            if (! is_string($newPhotoPath)) {
                throw ValidationException::withMessages([
                    'barber_foto' => 'Foto gagal diunggah. Foto sebelumnya tetap digunakan.',
                ]);
            }

            $oldPhotoPath = $barberProfile->foto;
        }

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        try {
            DB::transaction(function () use ($user, $barberProfile, $newPhotoPath): void {
                if (! $user->save()) {
                    throw new LogicException('Profile information could not be saved.');
                }

                if ($newPhotoPath !== null) {
                    $barberProfile->foto = $newPhotoPath;

                    if (! $barberProfile->save()) {
                        throw new LogicException('Barber profile photo could not be saved.');
                    }
                }
            });
        } catch (QueryException|LogicException $exception) {
            report($exception);

            if ($newPhotoPath !== null) {
                $this->deleteUploadedPhoto($newPhotoPath);
            }

            return Redirect::route('profile.edit')
                ->withInput()
                ->with('profile-error', 'Perubahan profil gagal disimpan. Foto sebelumnya tetap digunakan.');
        }

        if (
            $newPhotoPath !== null
            && $oldPhotoPath
            && str_starts_with($oldPhotoPath, 'barbers/')
            && ! Storage::disk('public')->delete($oldPhotoPath)
        ) {
            Log::warning('Unable to remove the previous barber profile photo.', [
                'path' => $oldPhotoPath,
            ]);
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    private function deleteUploadedPhoto(string $path): void
    {
        if (! Storage::disk('public')->delete($path)) {
            Log::error('Unable to remove an unsaved barber profile photo.', [
                'path' => $path,
            ]);
        }
    }
}
