<?php

namespace Tests\Feature;

use App\Models\Kost;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class RolePemilikTest extends TestCase
{
    use RefreshDatabase;

    private function makeKost(User $owner, string $name, bool $available = true): Kost
    {
        $kost = Kost::create([
            'name' => $name,
            'address' => 'Jl. Test',
            'description' => 'Deskripsi',
            'owner_id' => $owner->id,
        ]);

        Room::create([
            'kost_id' => $kost->id,
            'room_name' => 'Kamar 1',
            'price' => 500000,
            'availability' => $available,
            'description' => 'Kamar test',
        ]);

        return $kost;
    }

    public function test_public_registration_cannot_escalate_role(): void
    {
        $this->post('/register', [
            'username' => 'calonpenyewa',
            'email' => 'calon@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'calon@example.com',
            'role' => 'penyewa',
        ]);
    }

    public function test_login_redirects_according_to_role(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'admin-login@example.com']);
        $pemilik = User::factory()->pemilik()->create(['email' => 'pemilik-login@example.com']);
        $penyewa = User::factory()->penyewa()->create(['email' => 'penyewa-login@example.com']);

        // Factory default password is "password".
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard-admin.index'));
        $this->post('/logout');

        $this->post('/login', ['email' => $pemilik->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard-pemilik.index'));
        $this->post('/logout');

        $this->post('/login', ['email' => $penyewa->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard-penyewa.index'));
    }

    public function test_pemilik_only_sees_own_kosts(): void
    {
        $pemilik1 = User::factory()->pemilik()->create();
        $pemilik2 = User::factory()->pemilik()->create();
        $this->makeKost($pemilik1, 'Kost Milik Satu');
        $this->makeKost($pemilik2, 'Kost Milik Dua');

        $this->actingAs($pemilik1)
            ->get(route('dashboard-pemilik.index'))
            ->assertOk()
            ->assertSee('Kost Milik Satu')
            ->assertDontSee('Kost Milik Dua');
    }

    public function test_pemilik_cannot_touch_other_owners_kost(): void
    {
        $pemilik1 = User::factory()->pemilik()->create();
        $pemilik2 = User::factory()->pemilik()->create();
        $kostMilikLain = $this->makeKost($pemilik2, 'Kost Orang Lain');

        $this->actingAs($pemilik1)
            ->get(route('dashboard-pemilik.edit', $kostMilikLain->id))
            ->assertNotFound();

        $this->actingAs($pemilik1)
            ->delete(route('dashboard-pemilik.destroy', $kostMilikLain->id))
            ->assertNotFound();

        $this->assertDatabaseHas('kosts', ['id' => $kostMilikLain->id]);
    }

    public function test_pemilik_store_ignores_forged_owner_id(): void
    {
        $pemilik1 = User::factory()->pemilik()->create();
        $pemilik2 = User::factory()->pemilik()->create();

        $this->actingAs($pemilik1)->post(route('dashboard-pemilik.store'), [
            'name' => 'Kost Baru Pemilik',
            'address' => 'Jl. Baru',
            'description' => 'Deskripsi baru',
            'owner_id' => $pemilik2->id,
            'room_name' => 'Kamar Baru',
            'price' => 600000,
            'availability' => 1,
            'image' => UploadedFile::fake()->create('photo.jpg', 64, 'image/jpeg'),
        ])->assertRedirect(route('dashboard-pemilik.index'));

        $this->assertDatabaseHas('kosts', [
            'name' => 'Kost Baru Pemilik',
            'owner_id' => $pemilik1->id,
        ]);
    }

    public function test_admin_can_create_pemilik_user_but_cannot_delete_self(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('dashboard-admin.userStore'), [
            'username' => 'pemilikbaru',
            'email' => 'pemilikbaru@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'pemilik',
        ])->assertRedirect(route('dashboard-admin.daftarUser'));

        $this->assertDatabaseHas('users', [
            'email' => 'pemilikbaru@example.com',
            'role' => 'pemilik',
        ]);

        $this->actingAs($admin)
            ->delete(route('dashboard-admin.userDestroy', $admin->id))
            ->assertSessionHasErrors('user');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_sees_all_kosts(): void
    {
        $admin = User::factory()->admin()->create();
        $pemilik = User::factory()->pemilik()->create();
        $this->makeKost($pemilik, 'Kost Terlihat Admin');

        $this->actingAs($admin)
            ->get(route('dashboard-admin.index'))
            ->assertOk()
            ->assertSee('Kost Terlihat Admin');
    }

    public function test_penyewa_can_book_and_cancel_only_own_booking(): void
    {
        $penyewa = User::factory()->penyewa()->create();
        $penyewaLain = User::factory()->penyewa()->create();
        $pemilik = User::factory()->pemilik()->create();
        $kost = $this->makeKost($pemilik, 'Kost Booking');
        $room = $kost->rooms()->first();

        $this->actingAs($penyewa)->post(route('booking.store'), [
            'room_id' => $room->id,
            'start_date' => now()->addDays(7)->toDateString(),
            'end_date' => now()->addDays(37)->toDateString(),
        ])->assertRedirect(route('booking.index'));

        $this->assertDatabaseHas('bookings', [
            'room_id' => $room->id,
            'user_id' => $penyewa->id,
            'status' => 'pending',
        ]);

        $bookingId = $this->app['db']
            ->table('bookings')->where('user_id', $penyewa->id)->value('id');

        $this->actingAs($penyewaLain)
            ->delete(route('booking.destroy', $bookingId))
            ->assertNotFound();

        $this->actingAs($penyewa)
            ->delete(route('booking.destroy', $bookingId))
            ->assertRedirect(route('booking.index'));

        $this->assertDatabaseHas('bookings', [
            'id' => $bookingId,
            'status' => 'cancelled',
        ]);
    }

    public function test_penyewa_cannot_book_unavailable_room(): void
    {
        $penyewa = User::factory()->penyewa()->create();
        $pemilik = User::factory()->pemilik()->create();
        $kost = $this->makeKost($pemilik, 'Kost Penuh', false);

        $this->actingAs($penyewa)->post(route('booking.store'), [
            'room_id' => $kost->rooms()->first()->id,
            'start_date' => now()->addDays(7)->toDateString(),
            'end_date' => now()->addDays(37)->toDateString(),
        ])->assertSessionHasErrors('room_id');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_guest_and_wrong_role_are_redirected(): void
    {
        $penyewa = User::factory()->penyewa()->create();

        $this->get(route('dashboard-pemilik.index'))
            ->assertRedirect('/login');

        $this->actingAs($penyewa)
            ->get(route('dashboard-admin.index'))
            ->assertRedirect('/');
    }
}
