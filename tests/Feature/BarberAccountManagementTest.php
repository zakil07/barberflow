<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BarberAccountManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_barber_account_management(): void
    {
        $this->get(route('barber-accounts.index'))
            ->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_access_barber_account_management(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('barber-accounts.index'))
            ->assertForbidden();
    }

    public function test_admin_can_promote_a_customer_without_using_submitted_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($admin)
            ->patch(route('barber-accounts.promote', $customer), ['role' => 'admin'])
            ->assertRedirect(route('barber-accounts.index'));

        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'role' => 'barber',
        ]);
    }

    public function test_admin_cannot_promote_an_admin_or_existing_barber_again(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $otherAdmin = User::factory()->create(['role' => 'admin']);
        $barber = User::factory()->create(['role' => 'barber']);

        $this->actingAs($admin)
            ->patch(route('barber-accounts.promote', $otherAdmin))
            ->assertNotFound();

        $this->actingAs($admin)
            ->patch(route('barber-accounts.promote', $barber))
            ->assertNotFound();

        $this->assertDatabaseHas('users', [
            'id' => $otherAdmin->id,
            'role' => 'admin',
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $barber->id,
            'role' => 'barber',
        ]);
    }

    public function test_public_registration_cannot_choose_the_barber_role(): void
    {
        $this->post('/register', [
            'name' => 'New Barber Candidate',
            'email' => 'candidate@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'barber',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'candidate@example.com',
            'role' => 'customer',
        ]);
    }
}
