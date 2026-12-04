<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public static function roles(): array
    {
        return [[User::ROLE_ADMIN, 'admin.dashboard'], [User::ROLE_OWNER, 'owner.dashboard']];
    }

    #[DataProvider('roles')]
    public function test_backup_login_uses_the_database_role_and_regenerates_the_session(string $role, string $dashboard): void
    {
        $account = User::factory()->create(['role' => $role]);
        $this->withSession(['marker' => 'kept']);
        $oldId = session()->getId();

        $this->post(route('login.store'), [
            'email' => ' '.strtoupper($account->email).' ',
            'password' => 'Cucigo-fixture-only!',
            'role' => $role === 'owner' ? 'admin' : 'owner',
        ])->assertRedirectToRoute($dashboard);

        $this->assertAuthenticatedAs($account);
        $this->assertNotSame($oldId, session()->getId());
        $this->assertNotNull($account->fresh()->last_login_at);

        $this->post(route('logout'))->assertRedirectToRoute('login');
        $this->assertGuest();
    }

    public function test_wrong_credentials_and_inactive_accounts_are_rejected(): void
    {
        $active = User::factory()->create();
        $inactive = User::factory()->inactive()->create();
        $this->post(route('login.store'), ['email' => $active->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');
        $this->post(route('login.store'), ['email' => $inactive->email, 'password' => 'Cucigo-fixture-only!'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_repeated_login_attempts_are_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), ['email' => 'blocked@example.test', 'password' => 'wrong'])
                ->assertSessionHasErrors('email');
        }
        $this->post(route('login.store'), ['email' => 'blocked@example.test', 'password' => 'wrong'])
            ->assertTooManyRequests();
    }

    public function test_role_middleware_and_active_account_recheck_apply_on_server(): void
    {
        $admin = User::factory()->create();
        $owner = User::factory()->owner()->create();
        $this->get(route('admin.dashboard'))->assertRedirectToRoute('login');
        $this->actingAs($admin)->get(route('owner.reports.excel'))->assertForbidden();
        $this->actingAs($owner)->post(route('admin.orders.store'))->assertForbidden();

        User::whereKey($admin->id)->update(['is_active' => false]);
        $this->actingAs($admin->fresh())->get(route('admin.dashboard'))->assertRedirectToRoute('login');
        $this->assertGuest();
    }

    public function test_google_rejects_missing_oauth_state_with_the_real_provider(): void
    {
        $this->configureGoogle();
        $this->withSession(['state' => 'expected-state'])->get(route('google.callback', ['state' => 'wrong-state', 'code' => 'unused']))
            ->assertRedirectToRoute('login')
            ->assertSessionHasErrors('google');
        $this->assertGuest();
    }

    public function test_google_denies_unregistered_inactive_and_unverified_identities(): void
    {
        $this->configureGoogle();
        $inactive = User::factory()->inactive()->create();
        $active = User::factory()->create();
        $this->googleIdentities([
            $this->identity('unregistered@example.test'),
            $this->identity($inactive->email),
            $this->identity($active->email, verified: false),
        ]);

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->get(route('google.callback'))->assertRedirectToRoute('login')->assertSessionHasErrors('google');
            $this->assertGuest();
        }

        $this->assertDatabaseCount('users', 2);
        $this->assertNull($active->fresh()->google_id);
        $this->assertNull($inactive->fresh()->google_id);
    }

    public function test_google_binds_one_verified_subject_and_rejects_a_different_subject(): void
    {
        $this->configureGoogle();
        $account = User::factory()->owner()->create();
        $this->googleIdentities([
            $this->identity($account->email, subject: 'first-subject'),
            $this->identity($account->email, subject: 'another-subject'),
        ]);

        $this->get(route('google.callback'))->assertRedirectToRoute('owner.dashboard');
        $this->assertAuthenticatedAs($account);
        $this->assertSame('first-subject', $account->fresh()->google_id);
        $this->post(route('logout'));

        $this->get(route('google.callback'))->assertRedirectToRoute('login')->assertSessionHasErrors('google');
        $this->assertGuest();
        $this->assertSame('first-subject', $account->fresh()->google_id);
    }

    public function test_first_owner_is_created_with_a_hashed_password_once(): void
    {
        $password = 'private-fixture-owner!';
        $this->artisan('cucigo:create-owner')
            ->expectsQuestion('Nama pemilik', 'Pemilik Uji')
            ->expectsQuestion('Email pemilik', 'OWNER@EXAMPLE.TEST')
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', $password)
            ->expectsQuestion('Ulangi kata sandi', $password)
            ->assertSuccessful();

        $account = User::where('role', User::ROLE_OWNER)->sole();
        $this->assertSame('owner@example.test', $account->email);
        $this->assertTrue(Hash::check($password, $account->password));
        $this->artisan('cucigo:create-owner')->assertFailed();
    }

    private function configureGoogle(): void
    {
        config(['services.google' => [
            'client_id' => 'test-client-id',
            'client_secret' => 'test-client-secret',
            'redirect' => route('google.callback'),
        ]]);
    }

    private function googleIdentities(array $identities): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->times(count($identities))->andReturn(...$identities);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    private function identity(string $email, string $subject = 'google-fixture', bool $verified = true): GoogleUser
    {
        return (new GoogleUser)->setRaw(['email_verified' => $verified])->map(['email' => $email, 'id' => $subject]);
    }
}
