<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreServiceRequest;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function publicIndex(): View
    {
        $services = Service::where('aktif', true)
            ->orderBy('nama')
            ->get();

        return view('services.public', compact('services'));
    }

    public function index(): View
    {
        $services = Service::withCount('appointments')
            ->latest()
            ->paginate(10);

        return view('services.index', compact('services'));
    }

    public function create(): View
    {
        return view('services.create');
    }

    public function store(StoreServiceRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['aktif'] = $request->boolean('aktif');

        Service::create($data);

        return redirect()
            ->route('services.index')
            ->with('success', 'Layanan berhasil ditambahkan.');
    }

    public function show(string $id): RedirectResponse
    {
        return redirect()->route('services.index');
    }

    public function edit(string $id): View
    {
        $service = Service::findOrFail($id);

        return view('services.edit', compact('service'));
    }

    public function update(StoreServiceRequest $request, string $id): RedirectResponse
    {
        $service = Service::findOrFail($id);

        $data = $request->validated();
        $data['aktif'] = $request->boolean('aktif');

        $service->update($data);

        return redirect()
            ->route('services.index')
            ->with('success', 'Layanan berhasil diperbarui.');
    }

    public function toggleActive(string $id): RedirectResponse
    {
        $service = Service::findOrFail($id);
        $service->update(['aktif' => ! $service->aktif]);

        $message = $service->aktif
            ? 'Layanan berhasil diaktifkan.'
            : 'Layanan berhasil dinonaktifkan.';

        return redirect()
            ->route('services.index')
            ->with('success', $message);
    }

    public function destroy(string $id): RedirectResponse
    {
        $service = Service::findOrFail($id);

        if ($service->appointments()->exists()) {
            return redirect()
                ->route('services.index')
                ->with(
                    'error',
                    'Layanan tidak dapat dihapus karena sudah memiliki riwayat reservasi. Nonaktifkan layanan sebagai gantinya.'
                );
        }

        $service->delete();

        return redirect()
            ->route('services.index')
            ->with('success', 'Layanan berhasil dihapus.');
    }
}