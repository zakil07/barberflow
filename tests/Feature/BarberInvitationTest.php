<?php

namespace Tests\Feature;

use App\Mail\BarberInvitationMail;
use App\Models\Barber;
use App\Models\BarberInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BarberInvitationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_open_and_send_barber_invitations(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->get(route('barber-invitations.create'))
            ->assertRedirect(route('login'));

        $this->actingAs($customer)
            ->get(route('barber-invitations.create'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->post(route('barber-invitations.store'), [
                'name' => 'Candidate',
                'email' => 'candidate@example.test',
            ])
            ->assertForbidden();

        Mail::fake();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('barber-invitations.create'))
            ->assertOk();
    }

    public function test_admin_can_send_an_invitation_without_creating_an_account(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('barber-invitations.store'), [
                'name' => 'Invited Barber',
                'email' => 'invited@example.test',
            ])
            ->assertRedirect(route('barbers.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['email' => 'invited@example.test']);
        $this->assertDatabaseHas('barber_invitations', [
            'email' => 'invited@example.test',
            'used_at' => null,
        ]);

        Mail::assertSent(BarberInvitationMail::class, function (BarberInvitationMail $mail): bool {
            return $mail->hasTo('invited@example.test')
                && preg_match(
                    '#/barber-invitations/[a-f0-9]{64}$#',
                    (string) parse_url($mail->inviteUrl, PHP_URL_PATH),
                ) === 1;
        });
    }

    public function test_existing_accounts_and_active_invitations_cannot_receive_another_invitation(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create(['email' => 'existing@example.test']);
        $this->createInvitation('active@example.test');

        $this->actingAs($admin)
            ->from(route('barber-invitations.create'))
            ->post(route('barber-invitations.store'), [
                'name' => 'Existing',
                'email' => 'existing@example.test',
            ])
            ->assertRedirect(route('barber-invitations.create'))
            ->assertSessionHasErrors('email');

        $this->post(route('barber-invitations.store'), [
            'name' => 'Already Invited',
            'email' => 'active@example.test',
        ])
            ->assertRedirect(route('barber-invitations.create'))
            ->assertSessionHasErrors('email');

        Mail::assertNothingSent();
    }

    public function test_valid_invitation_creates_a_barber_account_and_can_only_be_used_once(): void
    {
        $invitation = $this->createInvitation('newbarber@example.test');

        $this->get(route('barber-invitations.accept', $invitation['token']))
            ->assertOk()
            ->assertSee('newbarber@example.test');

        $this->post(route('barber-invitations.complete', $invitation['token']), [
            'name' => 'New Barber',
            'nama_tampilan' => 'New Barber Studio',
            'bio' => 'Experienced barber',
            'password' => 'A-strong-password-123',
            'password_confirmation' => 'A-strong-password-123',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $user = User::query()->where('email', 'newbarber@example.test')->firstOrFail();
        $this->assertSame('barber', $user->role);
        $this->assertNotNull($user->email_verified_at);
        $this->assertDatabaseHas('barbers', [
            'user_id' => $user->id,
            'nama_tampilan' => 'New Barber Studio',
            'bio' => 'Experienced barber',
        ]);
        $this->assertNotNull($invitation['record']->refresh()->used_at);

        $this->post(route('barber-invitations.complete', $invitation['token']), [
            'name' => 'Attacker',
            'nama_tampilan' => 'Another Profile',
            'password' => 'A-strong-password-123',
            'password_confirmation' => 'A-strong-password-123',
        ])
            ->assertRedirect(route('barber-invitations.accept', $invitation['token']))
            ->assertSessionHasErrors('invitation');

        $this->assertSame(1, User::query()->where('email', 'newbarber@example.test')->count());
        $this->assertSame(1, Barber::query()->where('user_id', $user->id)->count());
    }

    public function test_expired_or_invalid_invitation_does_not_reveal_account_details(): void
    {
        $expired = $this->createInvitation(
            'expired@example.test',
            expiresAt: now()->subSecond(),
        );

        $this->get(route('barber-invitations.accept', $expired['token']))
            ->assertOk()
            ->assertSee('Tautan undangan tidak valid, sudah kedaluwarsa, atau telah digunakan.')
            ->assertDontSee('expired@example.test');

        $this->post(route('barber-invitations.complete', $expired['token']), [
            'name' => 'Expired',
            'nama_tampilan' => 'Expired Barber',
            'password' => 'A-strong-password-123',
            'password_confirmation' => 'A-strong-password-123',
        ])
            ->assertRedirect(route('barber-invitations.accept', $expired['token']))
            ->assertSessionHasErrors('invitation');

        $this->get(route('barber-invitations.accept', str_repeat('a', 64)))
            ->assertOk()
            ->assertSee('Tautan undangan tidak valid, sudah kedaluwarsa, atau telah digunakan.');
    }

    public function test_admin_invitation_sending_is_rate_limited(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => 'admin']);

        for ($number = 1; $number <= 5; $number++) {
            $this->actingAs($admin)
                ->post(route('barber-invitations.store'), [
                    'name' => "Candidate {$number}",
                    'email' => "candidate{$number}@example.test",
                ])
                ->assertRedirect(route('barbers.index'));
        }

        $this->actingAs($admin)
            ->post(route('barber-invitations.store'), [
                'name' => 'Rate Limited Candidate',
                'email' => 'rate-limited@example.test',
            ])
            ->assertTooManyRequests();

        Mail::assertSent(BarberInvitationMail::class, 5);
    }

    private function createInvitation(string $email, mixed $expiresAt = null): array
    {
        $token = bin2hex(random_bytes(32));
        $record = BarberInvitation::create([
            'name' => 'Invited Candidate',
            'email' => $email,
            'token_hash' => hash('sha256', $token),
            'expires_at' => $expiresAt ?? now()->addHours(72),
        ]);

        return [
            'token' => $token,
            'record' => $record,
        ];
    }
}
