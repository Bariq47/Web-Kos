<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Kost;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiAdminTest extends TestCase
{
    use RefreshDatabase;

    private function makeBooking(User $penyewa, string $status = 'pending'): Booking
    {
        $owner = User::factory()->pemilik()->create();
        $kost = Kost::create([
            'name' => 'Kost Admin API',
            'address' => 'Jl. Admin',
            'description' => 'Deskripsi',
            'owner_id' => $owner->id,
        ]);
        $room = Room::create([
            'kost_id' => $kost->id,
            'room_name' => 'Kamar Admin',
            'price' => 750000,
            'availability' => true,
            'description' => 'Kamar',
        ]);

        return Booking::create([
            'room_id' => $room->id,
            'user_id' => $penyewa->id,
            'booking_date' => now()->toDateString(),
            'start_date' => now()->addDays(7)->toDateString(),
            'end_date' => now()->addDays(37)->toDateString(),
            'status' => $status,
        ]);
    }

    public function test_non_admin_and_guest_are_rejected(): void
    {
        $this->getJson('/api/v1/admin/users')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'unauthenticated');

        $pemilik = User::factory()->pemilik()->create();
        Sanctum::actingAs($pemilik, ['role:pemilik']);

        $this->getJson('/api/v1/admin/users')
            ->assertForbidden()
            ->assertJsonPath('code', 'forbidden');
    }

    public function test_admin_can_list_users_filtered_by_role(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->pemilik()->count(2)->create();
        User::factory()->penyewa()->create();
        Sanctum::actingAs($admin, ['role:admin']);

        $this->getJson('/api/v1/admin/users?role=pemilik')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.role', 'pemilik');
    }

    public function test_admin_can_create_pemilik_user(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin, ['role:admin']);

        $this->postJson('/api/v1/admin/users', [
            'username' => 'pemilikbaru',
            'email' => 'pemilikbaru@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'pemilik',
        ])
            ->assertCreated()
            ->assertJsonPath('data.role', 'pemilik');

        $this->assertDatabaseHas('users', [
            'email' => 'pemilikbaru@example.com',
            'role' => 'pemilik',
        ]);

        $this->postJson('/api/v1/admin/users', [
            'username' => 'rolejahat',
            'email' => 'rolejahat@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'superadmin',
        ])->assertUnprocessable()->assertJsonValidationErrors('role');
    }

    public function test_admin_update_user_keeps_password_when_blank(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->penyewa()->create();
        Sanctum::actingAs($admin, ['role:admin']);

        $this->patchJson('/api/v1/admin/users/'.$target->id, [
            'username' => $target->username,
            'email' => $target->email,
            'role' => 'pemilik',
            'password' => '',
            'password_confirmation' => '',
        ])->assertOk()->assertJsonPath('data.role', 'pemilik');

        $this->assertTrue(Hash::check('password', $target->fresh()->password));
    }

    public function test_last_admin_cannot_be_demoted_and_self_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin, ['role:admin']);

        $this->patchJson('/api/v1/admin/users/'.$admin->id, [
            'username' => $admin->username,
            'email' => $admin->email,
            'role' => 'penyewa',
        ])->assertUnprocessable()->assertJsonValidationErrors('role');

        $this->deleteJson('/api/v1/admin/users/'.$admin->id)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('user');

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin']);
    }

    public function test_admin_can_delete_other_user(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->penyewa()->create();
        Sanctum::actingAs($admin, ['role:admin']);

        $this->deleteJson('/api/v1/admin/users/'.$target->id)
            ->assertNoContent();

        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }

    public function test_admin_kosts_crud_and_owner_assignment_validation(): void
    {
        $admin = User::factory()->admin()->create();
        $pemilik = User::factory()->pemilik()->create();
        $penyewa = User::factory()->penyewa()->create();
        Sanctum::actingAs($admin, ['role:admin']);

        $this->postJson('/api/v1/admin/kosts', [
            'name' => 'Kost Admin',
            'address' => 'Jl. Admin',
            'description' => 'Deskripsi',
            'owner_id' => $penyewa->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('owner_id');

        $response = $this->postJson('/api/v1/admin/kosts', [
            'name' => 'Kost Admin',
            'address' => 'Jl. Admin',
            'description' => 'Deskripsi',
            'owner_id' => $pemilik->id,
        ])->assertCreated()->assertJsonPath('data.owner_id', $pemilik->id);

        $kostId = $response->json('data.id');

        $this->getJson('/api/v1/admin/kosts?owner_id='.$pemilik->id)
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->patchJson('/api/v1/admin/kosts/'.$kostId, ['owner_id' => null])
            ->assertOk()
            ->assertJsonPath('data.owner_id', null);

        $this->deleteJson('/api/v1/admin/kosts/'.$kostId)
            ->assertNoContent();
    }

    public function test_admin_can_list_and_confirm_bookings(): void
    {
        $admin = User::factory()->admin()->create();
        $penyewa = User::factory()->penyewa()->create();
        $booking = $this->makeBooking($penyewa, 'pending');
        Sanctum::actingAs($admin, ['role:admin']);

        $this->getJson('/api/v1/admin/bookings?status=pending')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->postJson('/api/v1/admin/bookings/'.$booking->id.'/confirm')
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed');

        $this->postJson('/api/v1/admin/bookings/'.$booking->id.'/confirm')
            ->assertStatus(409)
            ->assertJsonPath('code', 'invalid_state');
    }
}
