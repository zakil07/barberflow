<?php

namespace App\Http\Controllers;

use App\Models\Barber;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BarberController extends Controller
{
    public function index(): View
    {
        $barbers = Barber::withCount('appointments')
            ->latest()
            ->paginate(10);

        return view('barbers.index', compact('barbers'));
    }

    public function create(): View
    {
        $barberUsers = $this->availableBarberUsers();

        return view('barbers.create', compact('barberUsers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', 'barber'),
                Rule::unique('barbers', 'user_id'),
            ],
            'nama_tampilan' => ['required', 'string', 'max:255'],
            'bio' => ['nullable', 'string'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'aktif' => ['sometimes', 'boolean'],
        ]);

        $userId = $validated['user_id'];
        unset($validated['user_id']);

        $validated['aktif'] = $request->boolean('aktif');

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')->store('barbers', 'public');
        }

        $barber = new Barber($validated);
        $barber->user_id = $userId;
        $barber->save();

        return redirect()
            ->route('barbers.index')
            ->with('success', 'Barber berhasil ditambahkan.');
    }

    public function show(string $id): View
    {
        $barber = Barber::findOrFail($id);

        return view('barbers.show', compact('barber'));
    }

    public function edit(string $id): View
    {
        $barber = Barber::findOrFail($id);
        $barberUsers = $this->availableBarberUsers($barber);

        return view('barbers.edit', compact('barber', 'barberUsers'));
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $barber = Barber::findOrFail($id);

        $validated = $request->validate([
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', 'barber'),
                Rule::unique('barbers', 'user_id')->ignore($barber->id),
            ],
            'nama_tampilan' => ['required', 'string', 'max:255'],
            'bio' => ['nullable', 'string'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'aktif' => ['sometimes', 'boolean'],
        ]);

        $userId = $validated['user_id'];
        unset($validated['user_id']);

        $validated['aktif'] = $request->boolean('aktif');

        $fotoLama = $barber->foto;

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')->store('barbers', 'public');
        }

        $barber->fill($validated);
        $barber->user_id = $userId;
        $barber->save();

        if (
            $request->hasFile('foto')
            && $fotoLama
            && str_starts_with($fotoLama, 'barbers/')
        ) {
            Storage::disk('public')->delete($fotoLama);
        }

        return redirect()
            ->route('barbers.index')
            ->with('success', 'Data barber berhasil diperbarui.');
    }

    public function toggleActive(string $id): RedirectResponse
    {
        $barber = Barber::findOrFail($id);
        $barber->update(['aktif' => ! $barber->aktif]);

        $pesan = $barber->aktif
            ? 'Barber berhasil diaktifkan.'
            : 'Barber berhasil dinonaktifkan.';

        return redirect()
            ->route('barbers.index')
            ->with('success', $pesan);
    }

    public function destroy(string $id): RedirectResponse
    {
        $barber = Barber::findOrFail($id);

        if ($barber->appointments()->exists()) {
            return redirect()
                ->route('barbers.index')
                ->with(
                    'error',
                    'Barber tidak dapat dihapus karena sudah memiliki riwayat reservasi. Nonaktifkan barber sebagai gantinya.'
                );
        }

        if ($barber->foto && str_starts_with($barber->foto, 'barbers/')) {
            Storage::disk('public')->delete($barber->foto);
        }

        $barber->delete();

        return redirect()
            ->route('barbers.index')
            ->with('success', 'Barber berhasil dihapus.');
    }

    private function availableBarberUsers(?Barber $barber = null): Collection
    {
        return User::query()
            ->where('role', 'barber')
            ->where(function ($query) use ($barber) {
                $query->whereDoesntHave('barberProfile');

                if ($barber) {
                    $query->orWhereHas('barberProfile', function ($profileQuery) use ($barber) {
                        $profileQuery->whereKey($barber->id);
                    });
                }
            })
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}