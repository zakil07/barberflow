<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAppointmentRequest;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isAdmin = $user->role === 'admin';

        $rules = [
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date'],
            'status' => ['nullable', Rule::in(Appointment::STATUSES)],
            'barber_id' => ['nullable', 'integer', 'exists:barbers,id'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
        ];

        if ($isAdmin) {
            $rules['customer'] = ['nullable', 'string', 'max:100'];
        }

        $filters = $request->validate($rules);

        $query = Appointment::with(['customer', 'barber', 'service']);

        if ($user->role === 'barber') {
            $query->whereHas('barber', function ($barberQuery) use ($user) {
                $barberQuery->where('user_id', $user->id);
            });
        } elseif ($user->role === 'customer') {
            $query->where('customer_id', $user->id);
        } elseif (! $isAdmin) {
            abort(403);
        }

        $query->latest();

        if (! empty($filters['from_date'])) {
            $query->whereDate('tanggal_mulai', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('tanggal_mulai', '<=', $filters['to_date']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['barber_id'])) {
            $query->where('barber_id', $filters['barber_id']);
        }

        if (! empty($filters['service_id'])) {
            $query->where('service_id', $filters['service_id']);
        }

        if ($isAdmin && ! empty($filters['customer'])) {
            $customerName = trim($filters['customer']);

            $query->whereHas('customer', function ($customerQuery) use ($customerName) {
                $customerQuery->where('name', 'like', '%' . $customerName . '%');
            });
        }

        $appointments = $query
            ->paginate(10)
            ->withQueryString();

        // Ambil semua barber/layanan supaya reservasi lama tetap bisa difilter,
        // termasuk jika barber atau layanan sekarang sudah tidak aktif.
        $barbers = Barber::orderBy('nama_tampilan')->get();
        $services = Service::orderBy('nama')->get();

        return view('appointments.index', compact(
            'appointments',
            'barbers',
            'services',
            'filters'
        ));
    }

    public function create(): View
    {
        $barbers = Barber::where('aktif', true)->get();
        $services = Service::where('aktif', true)->get();

        return view('appointments.create', compact('barbers', 'services'));
    }

    public function store(StoreAppointmentRequest $request): RedirectResponse
    {
        $validated = $request->validated();    #

        $barber = Barber::where('aktif', true)
            ->find($validated['barber_id']);

        if (! $barber) {
            return back()
                ->withInput()
                ->withErrors([
                    'barber_id' => 'Barber yang dipilih tidak tersedia.',
                ]);
        }

        $service = Service::where('aktif', true)
            ->find($validated['service_id']);

        if (! $service) {
            return back()
                ->withInput()
                ->withErrors([
                    'service_id' => 'Layanan yang dipilih tidak tersedia.',
                ]);
        }

        $tanggalMulai = Carbon::parse($validated['tanggal_mulai']);
        $tanggalSelesai = $tanggalMulai->copy()
            ->addMinutes($service->durasi_menit);

        $bentrok = Appointment::where('barber_id', $barber->id)   #
            ->whereNotIn('status', ['cancelled'])
            ->where('tanggal_mulai', '<', $tanggalSelesai)
            ->where('tanggal_selesai', '>', $tanggalMulai)
            ->exists();

        if ($bentrok) {     #
            return back()
                ->withInput()
                ->withErrors([
                    'tanggal_mulai' => 'Barber sudah memiliki reservasi pada waktu tersebut.',
                ]);
        }

        Appointment::create([    #
            'customer_id' => $request->user()->id,
            'barber_id' => $barber->id,
            'service_id' => $service->id,
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_selesai' => $tanggalSelesai,
            'status' => 'pending',
            'catatan' => $validated['catatan'] ?? null,
        ]);

        return redirect()
            ->route('appointments.index')
            ->with('success', 'Reservasi berhasil dibuat.');
    }

    public function show(string $id): RedirectResponse
    {
        return redirect()->route('appointments.index');
    }

    public function edit(string $id): RedirectResponse
    {
        // Status reservasi admin diubah langsung dari halaman daftar.
        return redirect()->route('appointments.index');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        abort_unless($request->user()->role === 'admin', 403);

        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in(Appointment::STATUSES),
            ],
        ]);

        $appointment = Appointment::findOrFail($id);
        $appointment->update($validated);

        return redirect()
            ->route('appointments.index')
            ->with('success', 'Status reservasi berhasil diperbarui.');
    }

    public function reschedule(Request $request, string $id): RedirectResponse
    {
        $appointment = Appointment::with('service')->findOrFail($id);

        $isAdmin = $request->user()->role === 'admin';
        $isOwner = (int) $appointment->customer_id === (int) $request->user()->id;

        abort_unless($isAdmin || $isOwner, 403);

        if (! in_array($appointment->status, ['pending', 'confirmed'], true)) {
            return redirect()
                ->route('appointments.index')
                ->with('error', 'Hanya reservasi pending atau confirmed yang dapat dijadwalkan ulang.');
        }

        if (! $appointment->service) {
            return redirect()
                ->route('appointments.index')
                ->with('error', 'Layanan reservasi tidak ditemukan, jadi jadwal tidak dapat diubah.');
        }

        $field = 'tanggal_mulai_' . $appointment->id;

        $validated = $request->validate([
            $field => ['required', 'date', 'after:now'],
        ], [
            $field . '.required' => 'Jadwal baru wajib diisi.',
            $field . '.date' => 'Format jadwal baru tidak valid.',
            $field . '.after' => 'Jadwal baru harus berada di waktu mendatang.',
        ]);

        $tanggalMulai = Carbon::parse($validated[$field]);
        $tanggalSelesai = $tanggalMulai->copy()
            ->addMinutes($appointment->service->durasi_menit);

        $bentrok = Appointment::where('id', '!=', $appointment->id)
            ->where('barber_id', $appointment->barber_id)
            ->whereNotIn('status', ['cancelled'])
            ->where('tanggal_mulai', '<', $tanggalSelesai)
            ->where('tanggal_selesai', '>', $tanggalMulai)
            ->exists();

        if ($bentrok) {
            return back()
                ->withInput()
                ->withErrors([
                    $field => 'Barber sudah memiliki reservasi pada waktu tersebut.',
                ]);
        }

        $appointment->update([
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_selesai' => $tanggalSelesai,
        ]);

        return redirect()
            ->route('appointments.index')
            ->with('success', 'Jadwal reservasi berhasil diperbarui.');
    }

    public function cancel(Request $request, string $id): RedirectResponse
    {
        $appointment = Appointment::findOrFail($id);

        $isAdmin = $request->user()->role === 'admin';
        $isOwner = (int) $appointment->customer_id === (int) $request->user()->id;

        abort_unless($isAdmin || $isOwner, 403);

        if (! in_array($appointment->status, ['pending', 'confirmed'], true)) {
            return redirect()
                ->route('appointments.index')
                ->with('error', 'Reservasi ini tidak dapat dibatalkan karena statusnya sudah berubah.');
        }

        $appointment->update(['status' => 'cancelled']);

        return redirect()
            ->route('appointments.index')
            ->with('success', 'Reservasi berhasil dibatalkan.');
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        abort_unless($request->user()->role === 'admin', 403);

        $appointment = Appointment::findOrFail($id);

        if (! in_array($appointment->status, ['completed', 'cancelled'], true)) {
            return redirect()
                ->route('appointments.index')
                ->with(
                    'error',
                    'Hanya reservasi yang selesai atau dibatalkan yang dapat dihapus.'
                );
        }

        $appointment->delete();

        return redirect()
            ->route('appointments.index')
            ->with('success', 'Riwayat reservasi berhasil dihapus.');
    }
}