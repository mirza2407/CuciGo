<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OwnerAdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_manages_only_administrators_and_backup_passwords_are_hashed(): void
    {
        $owner = User::factory()->owner()->create();
        $otherOwner = User::factory()->owner()->create();
        $password = 'Desk-login-fixture-2026!';
        $this->actingAs($owner);

        $response = $this->post(route('owner.admins.store'), [
            'name' => 'Admin Uji',
            'email' => 'admin.uji@Example.COM',
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertRedirect(route('owner.admins.index'));

        $this->assertStringNotContainsString($password, $response->headers->get('Location'));
        $admin = User::where('email', 'admin.uji@example.com')->firstOrFail();
        $this->assertSame(User::ROLE_ADMIN, $admin->role);
        $this->assertTrue(Hash::check($password, $admin->password));
        $this->assertNotSame($password, $admin->password);

        $newPassword = 'Updated-local-fixture-2026!';
        $this->patch(route('owner.admins.password', $admin), [
            'password' => $newPassword, 'password_confirmation' => $newPassword,
        ])->assertRedirect(route('owner.admins.index'));
        $this->assertTrue(Hash::check($newPassword, $admin->fresh()->password));
        $this->assertFalse(Hash::check($password, $admin->fresh()->password));

        DB::table('sessions')->insert(['id' => 'admin-session-test', 'user_id' => $admin->id, 'payload' => '', 'last_activity' => 1]);
        config(['session.driver' => 'database']);
        $this->patch(route('owner.admins.status', $admin), ['is_active' => '0'])->assertRedirect(route('owner.admins.index'));
        $this->assertFalse($admin->fresh()->is_active);
        $this->assertDatabaseMissing('sessions', ['id' => 'admin-session-test']);
        $this->patch(route('owner.admins.status', $admin), ['is_active' => '1'])->assertRedirect(route('owner.admins.index'));
        $this->assertTrue($admin->fresh()->is_active);
        $this->patch(route('owner.admins.status', $otherOwner), ['is_active' => '0'])->assertForbidden();
        $this->assertTrue($otherOwner->fresh()->is_active);
    }

    public function test_owner_price_update_uses_positive_integer_and_preserves_order_snapshot(): void
    {
        $owner = User::factory()->owner()->create();
        $service = Service::create(['name' => 'Cuci Saja', 'slug' => 'cuci-saja', 'price_per_kg' => 5000]);
        $order = Order::create([
            'order_code' => 'CUCI-SNAPSHOT',
            'tracking_token' => bin2hex(random_bytes(32)),
            'customer_id' => Customer::create(['name' => 'Pelanggan Uji'])->id,
            'service_id' => $service->id,
            'weight_kg' => '2.00',
            'price_per_kg' => 5000,
            'total_price' => 10000,
            'estimated_completion_at' => now()->addDay(),
        ]);

        $this->actingAs($owner)
            ->from(route('owner.services.index'))
            ->patch(route('owner.services.update', $service), ['price_per_kg' => '5.50'])
            ->assertSessionHasErrors('price_per_kg');
        $this->patch(route('owner.services.update', $service), ['price_per_kg' => 7250])
            ->assertRedirect(route('owner.services.index'));
        $this->assertSame(7250, $service->fresh()->price_per_kg);
        $this->assertSame(5000, $order->fresh()->price_per_kg);
        $this->assertSame(10000, $order->fresh()->total_price);

        $this->actingAs(User::factory()->create())
            ->patch(route('owner.services.update', $service), ['price_per_kg' => 8000])
            ->assertForbidden();
    }
}
