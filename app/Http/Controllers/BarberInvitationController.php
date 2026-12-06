<?php

namespace App\Http\Controllers;

use App\Mail\BarberInvitationMail;
use App\Models\Barber;
use App\Models\BarberInvitation;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class BarberInvitationController extends Controller
{
    private const INVITATION_HOURS = 72;

    private const INVALID_INVITATION_MESSAGE = 'Tautan undangan tidak valid, sudah kedaluwarsa, atau telah digunakan.';

    public function create(): View
    {
        return view('barbers.invitations.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ]);

        $email = Str::lower(trim($validated['email']));

        if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            return back()
                ->withInput()
                ->withErrors([
                    'email' => 'Email ini sudah memiliki akun. Promosi customer menjadi barber belum termasuk fitur undangan.',
                ]);
        }

        if (
            BarberInvitation::query()
                ->whereRaw('LOWER(email) = ?', [$email])
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->exists()
        ) {
            return back()
                ->withInput()
                ->withErrors(['email' => 'Undangan aktif untuk email ini sudah ada.']);
        }

        $token = bin2hex(random_bytes(32));
        $expiresAt = now()->addHours(self::INVITATION_HOURS);

        try {
            $invitation = DB::transaction(function () use ($validated, $email, $token, $expiresAt): ?BarberInvitation {
                $hasActiveInvitation = BarberInvitation::query()
                    ->whereRaw('LOWER(email) = ?', [$email])
                    ->whereNull('used_at')
                    ->where('expires_at', '>', now())
                    ->exists();

                if ($hasActiveInvitation) {
                    return null;
                }

                BarberInvitation::query()
                    ->whereRaw('LOWER(email) = ?', [$email])
                    ->delete();

                return BarberInvitation::create([
                    'name' => $validated['name'],
                    'email' => $email,
                    'token_hash' => hash('sha256', $token),
                    'expires_at' => $expiresAt,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            $invitation = null;
        }

        if (! $invitation) {
            return back()
                ->withInput()
                ->withErrors(['email' => 'Undangan aktif untuk email ini sudah ada.']);
        }

        try {
            Mail::to($email)->send(new BarberInvitationMail(
                name: $validated['name'],
                inviteUrl: route('barber-invitations.accept', $token),
                expiresAt: $expiresAt->toDayDateTimeString(),
            ));
        } catch (TransportExceptionInterface $exception) {
            $invitation->delete();
            report($exception);

            return back()
                ->withInput()
                ->withErrors(['email' => 'Undangan tidak dapat dikirim sekarang. Silakan coba kembali.']);
        }

        return redirect()
            ->route('barbers.index')
            ->with('success', 'Undangan barber berhasil dikirim.');
    }

    public function accept(string $token): View
    {
        $invitation = $this->findUsableInvitation($token);

        return view('barbers.invitations.accept', [
            'invitation' => $invitation,
            'invalidMessage' => self::INVALID_INVITATION_MESSAGE,
        ]);
    }

    public function complete(Request $request, string $token): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nama_tampilan' => ['required', 'string', 'max:100'],
            'bio' => ['nullable', 'string', 'max:5000'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        try {
            $completed = DB::transaction(function () use ($validated, $token): bool {
                $invitation = $this->findUsableInvitation($token);

                if (! $invitation || User::query()->where('email', $invitation->email)->exists()) {
                    return false;
                }

                $claimed = BarberInvitation::query()
                    ->whereKey($invitation->id)
                    ->whereNull('used_at')
                    ->where('expires_at', '>', now())
                    ->update([
                        'used_at' => now(),
                        'updated_at' => now(),
                    ]);

                if ($claimed !== 1) {
                    return false;
                }

                $user = User::create([
                    'name' => $validated['name'],
                    'email' => $invitation->email,
                    'password' => $validated['password'],
                    'role' => 'barber',
                    'email_verified_at' => now(),
                ]);

                $barber = new Barber([
                    'nama_tampilan' => $validated['nama_tampilan'],
                    'bio' => $validated['bio'] ?? null,
                    'aktif' => true,
                ]);
                $barber->user_id = $user->id;
                $barber->save();

                return true;
            });
        } catch (UniqueConstraintViolationException) {
            $completed = false;
        }

        if (! $completed) {
            return redirect()
                ->route('barber-invitations.accept', $token)
                ->withErrors(['invitation' => self::INVALID_INVITATION_MESSAGE]);
        }

        return redirect()
            ->route('login')
            ->with('status', 'Undangan diterima. Silakan masuk dengan email dan kata sandi yang baru dibuat.');
    }

    private function findUsableInvitation(string $token): ?BarberInvitation
    {
        return BarberInvitation::query()
            ->where('token_hash', hash('sha256', $token))
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->first();
    }
}
