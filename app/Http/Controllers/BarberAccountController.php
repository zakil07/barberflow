<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BarberAccountController extends Controller
{
    public function index(): View
    {
        $users = User::query()
            ->whereIn('role', ['customer', 'barber'])
            ->orderBy('name')
            ->paginate(15);

        return view('barbers.accounts', compact('users'));
    }

    public function promote(User $user): RedirectResponse
    {
        abort_unless($user->role === 'customer', 404);

        $user->role = 'barber';
        $user->save();

        return redirect()
            ->route('barber-accounts.index')
            ->with('success', 'Akun berhasil ditetapkan sebagai barber. Hubungkan akun ini ke profil barber secara terpisah.');
    }
}
