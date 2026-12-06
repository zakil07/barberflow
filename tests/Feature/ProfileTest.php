<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_barber_can_update_only_the_photo_on_their_own_profile(): void
    {
        Storage::fake('public');

        $barberUser = User::factory()->create(['role' => 'barber']);
        $otherBarberUser = User::factory()->create(['role' => 'barber']);
        $barberProfile = Barber::create([
            'user_id' => $barberUser->id,
            'nama_tampilan' => 'My Barber Profile',
            'foto' => 'barbers/old.jpg',
        ]);
        $otherBarberProfile = Barber::create([
            'user_id' => $otherBarberUser->id,
            'nama_tampilan' => 'Other Barber Profile',
            'foto' => 'barbers/other.jpg',
        ]);
        Storage::disk('public')->put('barbers/old.jpg', 'old photo');
        Storage::disk('public')->put('barbers/other.jpg', 'other photo');

        $response = $this->actingAs($barberUser)->patch('/profile', [
            'name' => $barberUser->name,
            'email' => $barberUser->email,
            'barber_foto' => UploadedFile::fake()->image('new-photo.jpg'),
        ]);

        $response->assertSessionHasNoErrors()->assertRedirect('/profile');

        $barberProfile->refresh();
        $otherBarberProfile->refresh();

        $this->assertStringStartsWith('barbers/', $barberProfile->foto);
        $this->assertNotSame('barbers/old.jpg', $barberProfile->foto);
        $this->assertSame('barbers/other.jpg', $otherBarberProfile->foto);
        Storage::disk('public')->assertExists($barberProfile->foto);
        Storage::disk('public')->assertMissing('barbers/old.jpg');
        Storage::disk('public')->assertExists('barbers/other.jpg');
    }

    public function test_invalid_barber_photo_keeps_the_existing_photo(): void
    {
        Storage::fake('public');

        $barberUser = User::factory()->create(['role' => 'barber']);
        $barberProfile = Barber::create([
            'user_id' => $barberUser->id,
            'nama_tampilan' => 'My Barber Profile',
            'foto' => 'barbers/old.jpg',
        ]);
        Storage::disk('public')->put('barbers/old.jpg', 'old photo');

        $response = $this->actingAs($barberUser)
            ->from('/profile')
            ->patch('/profile', [
                'name' => $barberUser->name,
                'email' => $barberUser->email,
                'barber_foto' => UploadedFile::fake()->create('invalid.pdf', 20, 'application/pdf'),
            ]);

        $response->assertSessionHasErrors('barber_foto');
        $this->assertSame('barbers/old.jpg', $barberProfile->refresh()->foto);
        Storage::disk('public')->assertExists('barbers/old.jpg');
    }

    public function test_customer_cannot_upload_a_barber_profile_photo(): void
    {
        Storage::fake('public');

        $customer = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($customer)
            ->from('/profile')
            ->patch('/profile', [
                'name' => $customer->name,
                'email' => $customer->email,
                'barber_foto' => UploadedFile::fake()->image('not-allowed.jpg'),
            ]);

        $response->assertSessionHasErrors('barber_foto');
        $this->assertSame([], Storage::disk('public')->allFiles('barbers'));
    }

    public function test_barber_without_a_linked_profile_cannot_upload_a_photo(): void
    {
        Storage::fake('public');

        $barberUser = User::factory()->create(['role' => 'barber']);

        $response = $this->actingAs($barberUser)
            ->from('/profile')
            ->patch('/profile', [
                'name' => $barberUser->name,
                'email' => $barberUser->email,
                'barber_foto' => UploadedFile::fake()->image('unlinked.jpg'),
            ]);

        $response->assertSessionHasErrors('barber_foto');
        $this->assertSame([], Storage::disk('public')->allFiles('barbers'));
    }

    public function test_failed_barber_profile_save_keeps_old_photo_and_removes_new_upload(): void
    {
        Storage::fake('public');

        $barberUser = User::factory()->create(['role' => 'barber']);
        $barberProfile = Barber::create([
            'user_id' => $barberUser->id,
            'nama_tampilan' => 'My Barber Profile',
            'foto' => 'barbers/old.jpg',
        ]);
        Storage::disk('public')->put('barbers/old.jpg', 'old photo');

        Event::listen('eloquent.saving: '.Barber::class, function (Barber $barber): ?bool {
            return $barber->isDirty('foto') ? false : null;
        });

        $response = $this->actingAs($barberUser)
            ->from('/profile')
            ->patch('/profile', [
                'name' => $barberUser->name,
                'email' => $barberUser->email,
                'barber_foto' => UploadedFile::fake()->image('new-photo.jpg'),
            ]);

        $response->assertSessionHas('profile-error');
        $this->assertSame('barbers/old.jpg', $barberProfile->refresh()->foto);
        Storage::disk('public')->assertExists('barbers/old.jpg');
        $this->assertSame(['barbers/old.jpg'], Storage::disk('public')->allFiles('barbers'));
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
