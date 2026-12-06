<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BarberOwnershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_assign_a_profile_to_a_barber_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $barberUser = User::factory()->create(['role' => 'barber']);

        $response = $this->actingAs($admin)->post(route('barbers.store'), [
            'user_id' => $barberUser->id,
            'nama_tampilan' => 'Barber Profile',
            'aktif' => true,
        ]);

        $response->assertRedirect(route('barbers.index'));
        $this->assertDatabaseHas('barbers', [
            'user_id' => $barberUser->id,
            'nama_tampilan' => 'Barber Profile',
        ]);
        $this->assertDatabaseMissing('barbers', [
            'user_id' => $admin->id,
            'nama_tampilan' => 'Barber Profile',
        ]);
    }

    public function test_admin_cannot_assign_a_non_barber_account_to_a_profile(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($admin)
            ->from(route('barbers.create'))
            ->post(route('barbers.store'), [
                'user_id' => $customer->id,
                'nama_tampilan' => 'Invalid Profile',
            ]);

        $response->assertSessionHasErrors('user_id');
        $this->assertDatabaseMissing('barbers', [
            'nama_tampilan' => 'Invalid Profile',
        ]);
    }

    public function test_barber_account_cannot_be_assigned_to_multiple_profiles(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $barberUser = User::factory()->create(['role' => 'barber']);
        $this->createBarberProfile($barberUser, 'Existing Profile');

        $response = $this->actingAs($admin)
            ->from(route('barbers.create'))
            ->post(route('barbers.store'), [
                'user_id' => $barberUser->id,
                'nama_tampilan' => 'Duplicate Profile',
            ]);

        $response->assertSessionHasErrors('user_id');
        $this->assertDatabaseMissing('barbers', [
            'nama_tampilan' => 'Duplicate Profile',
        ]);
    }

    public function test_admin_can_see_appointments_for_all_customers_and_barbers(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $barberUser = User::factory()->create(['role' => 'barber']);
        $service = $this->createService();
        $barber = $this->createBarberProfile($barberUser, 'Assigned Barber');
        $appointment = $this->createAppointment($customer, $barber, $service);

        $this->actingAs($admin)
            ->get(route('appointments.index'))
            ->assertOk()
            ->assertViewHas('appointments', fn ($appointments) => $appointments
                ->getCollection()
                ->modelKeys() === [$appointment->id]);
    }

    public function test_customer_can_only_see_their_own_appointments(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $otherCustomer = User::factory()->create(['role' => 'customer']);
        $barberUser = User::factory()->create(['role' => 'barber']);
        $service = $this->createService();
        $barber = $this->createBarberProfile($barberUser, 'Assigned Barber');
        $ownAppointment = $this->createAppointment($customer, $barber, $service);
        $this->createAppointment($otherCustomer, $barber, $service);

        $this->actingAs($customer)
            ->get(route('appointments.index'))
            ->assertOk()
            ->assertViewHas('appointments', fn ($appointments) => $appointments
                ->getCollection()
                ->modelKeys() === [$ownAppointment->id]);
    }

    public function test_barber_can_only_see_appointments_for_their_profile(): void
    {
        $barberUser = User::factory()->create(['role' => 'barber']);
        $otherBarberUser = User::factory()->create(['role' => 'barber']);
        $customer = User::factory()->create(['role' => 'customer']);
        $service = $this->createService();
        $ownBarber = $this->createBarberProfile($barberUser, 'Own Barber');
        $otherBarber = $this->createBarberProfile($otherBarberUser, 'Other Barber');
        $ownAppointment = $this->createAppointment($customer, $ownBarber, $service);
        $this->createAppointment($customer, $otherBarber, $service);

        $this->actingAs($barberUser)
            ->get(route('appointments.index'))
            ->assertOk()
            ->assertViewHas('appointments', fn ($appointments) => $appointments
                ->getCollection()
                ->modelKeys() === [$ownAppointment->id]);
    }

    public function test_barber_without_a_profile_cannot_see_other_barbers_appointments(): void
    {
        $unassignedBarberUser = User::factory()->create(['role' => 'barber']);
        $assignedBarberUser = User::factory()->create(['role' => 'barber']);
        $customer = User::factory()->create(['role' => 'customer']);
        $service = $this->createService();
        $assignedBarber = $this->createBarberProfile($assignedBarberUser, 'Assigned Barber');
        $this->createAppointment($customer, $assignedBarber, $service);

        $this->actingAs($unassignedBarberUser)
            ->get(route('appointments.index'))
            ->assertOk()
            ->assertViewHas('appointments', fn ($appointments) => $appointments
                ->getCollection()
                ->isEmpty());
    }

    private function createBarberProfile(User $user, string $displayName): Barber
    {
        $barber = new Barber([
            'nama_tampilan' => $displayName,
            'aktif' => true,
        ]);
        $barber->user()->associate($user);
        $barber->save();

        return $barber;
    }

    private function createService(): Service
    {
        return Service::create([
            'nama' => 'Test Service',
            'durasi_menit' => 30,
            'harga' => 100000,
            'aktif' => true,
        ]);
    }

    private function createAppointment(User $customer, Barber $barber, Service $service): Appointment
    {
        $start = now()->addDay();

        return Appointment::create([
            'customer_id' => $customer->id,
            'barber_id' => $barber->id,
            'service_id' => $service->id,
            'tanggal_mulai' => $start,
            'tanggal_selesai' => $start->copy()->addMinutes($service->durasi_menit),
            'status' => 'pending',
        ]);
    }
}
