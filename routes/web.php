<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\BarberController;
use App\Http\Controllers\BarberAccountController;
use App\Http\Controllers\BarberInvitationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('appointments.create')
        : redirect()->route('login');
});

Route::get('/layanan', [ServiceController::class, 'publicIndex'])
    ->name('services.public');

Route::middleware('guest')->group(function () {
    Route::get('/barber-invitations/{token}', [BarberInvitationController::class, 'accept'])
        ->where('token', '[a-f0-9]{64}')
        ->name('barber-invitations.accept');
    Route::post('/barber-invitations/{token}', [BarberInvitationController::class, 'complete'])
        ->middleware('throttle:10,1')
        ->where('token', '[a-f0-9]{64}')
        ->name('barber-invitations.complete');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/barber-invitations/create', [BarberInvitationController::class, 'create'])
        ->name('barber-invitations.create');
    Route::post('/barber-invitations', [BarberInvitationController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('barber-invitations.store');

    Route::get('/barber-accounts', [BarberAccountController::class, 'index'])
        ->name('barber-accounts.index');
    Route::patch('/barber-accounts/{user}/promote', [BarberAccountController::class, 'promote'])
        ->name('barber-accounts.promote');

    Route::patch('/services/{id}/toggle-active', [ServiceController::class, 'toggleActive'])
        ->name('services.toggle-active');

    Route::patch('/barbers/{id}/toggle-active', [BarberController::class, 'toggleActive'])
        ->name('barbers.toggle-active');

    Route::resource('services', ServiceController::class);
    Route::resource('barbers', BarberController::class);
});

Route::middleware('auth')->group(function () {
    Route::patch('/appointments/{id}/reschedule', [AppointmentController::class, 'reschedule'])
        ->name('appointments.reschedule');

    Route::patch('/appointments/{id}/cancel', [AppointmentController::class, 'cancel'])
        ->name('appointments.cancel');

    Route::resource('appointments', AppointmentController::class);

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';