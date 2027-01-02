<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Kost;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiPemilikTest extends TestCase
{
    use RefreshDatabase;

    private function makeKost(User $owner, string $name): Kost
    {
        return Kost::create([
            'name' => $name,
            'address' => 'Jl. Pemilik',
            'description' => 'Deskripsi',
            'owner_id' => $owner->id,
        ]);
    }

    private function makeRoom(Kost $kost, string $name = 'Kamar 1'): Room
    {
        return Room::create([
            'kost_id' => $kost->id,
            'room_name' => $name,
            'price' => 750000,
            'availability' => true,
            'description' => 'Kamar',
        ]);
    }

    public function test_pemilik_only_lists_own_kosts(): void
    {
        $pemilik1 = User::factory()->pemilik()->create();
        $pemilik2 = User::factory()->pemilik()->create();
        $this->makeKost($pemilik1, 'Kost Satu');
        $this->makeKost($pemilik2, 'Kost Dua');
        Sanctum::actingAs($pemilik1, ['role:pemilik']);

        $this->getJson('/api/v1/owner/kosts')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Kost Satu')
            ->assertJsonPath('data.0.owner_id', $pemilik1->id);
    }

    public function test_pemilik_create_kost_ignores_forged_owner_id(): void
    {
        $pemilik1 = User::factory()->pemilik()->create();
        $pemilik2 = User::factory()->pemilik()->create();
        Sanctum::actingAs($pemilik1, ['role:pemilik']);

        $this->post('/api/v1/owner/kosts', [
            'name' => 'Kost Baru API',
            'address' => 'Jl. Baru',
            'description' => 'Deskripsi baru',
            'owner_id' => $pemilik2->id,
            'photo' => UploadedFile::fake()->create('photo.jpg', 64, 'image/jpeg'),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Kost Baru API')
            ->assertJsonPath('data.owner_id', $pemilik1->id);

        $this->assertDatabaseHas('kosts', [
            'name' => 'Kost Baru API',
            'owner_id' => $pemilik1->id,
        ]);
    }

    public function test_pemilik_cannot_access_other_owners_kost(): void
    {
        $pemilik1 = User::factory()->pemilik()->create();
        $pemilik2 = User::factory()->pemilik()->create();
        $kostLain = $this->makeKost($pemilik2, 'Kost Orang Lain');
        Sanctum::actingAs($pemilik1, ['role:pemilik']);

        $this->getJson('/api/v1/owner/kosts/'.$kostLain->id)
            ->assertNotFound()->assertJsonPath('code', 'not_found');

        $this->patchJson('/api/v1/owner/kosts/'.$kostLain->id, ['name' => 'Dibajak'])
            ->assertNotFound();

        $this->deleteJson('/api/v1/owner/kosts/'.$kostLain->id)
            ->assertNotFound();

        $this->assertDatabaseHas('kosts', ['id' => $kostLain->id, 'name' => 'Kost Orang Lain']);
    }

    public function test_pemilik_can_update_and_delete_own_kost(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $kost = $this->makeKost($pemilik, 'Kost Lama');
        Sanctum::actingAs($pemilik, ['role:pemilik']);

        $this->patchJson('/api/v1/owner/kosts/'.$kost->id, ['name' => 'Kost Baru'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Kost Baru');

        $this->deleteJson('/api/v1/owner/kosts/'.$kost->id)
            ->assertNoContent();

        $this->assertDatabaseMissing('kosts', ['id' => $kost->id]);
    }

    public function test_pemilik_room_crud_is_scoped_to_own_kosts(): void
    {
        $pemilik1 = User::factory()->pemilik()->create();
        $pemilik2 = User::factory()->pemilik()->create();
        $kostMilik = $this->makeKost($pemilik1, 'Kost Milik');
        $kostLain = $this->makeKost($pemilik2, 'Kost Lain');
        $roomLain = $this->makeRoom($kostLain);
        Sanctum::actingAs($pemilik1, ['role:pemilik']);

        $this->postJson('/api/v1/owner/kosts/'.$kostMilik->id.'/rooms', [
            'room_name' => 'Kamar API',
            'price' => '800000.00',
            'price_per_day' => '80000.00',
            'availability' => true,
            'description' => 'Baru',
        ])->assertCreated()
            ->assertJsonPath('data.room_name', 'Kamar API')
            ->assertJsonPath('data.price_per_day', '80000.00');

        $this->postJson('/api/v1/owner/kosts/'.$kostLain->id.'/rooms', [
            'room_name' => 'Kamar Bajakan',
            'price' => 1,
            'price_per_day' => 1,
            'availability' => true,
        ])->assertNotFound();

        $this->patchJson('/api/v1/owner/rooms/'.$roomLain->id, ['price' => 1])
            ->assertNotFound();

        $this->deleteJson('/api/v1/owner/rooms/'.$roomLain->id)
            ->assertNotFound();

        $roomMilik = Room::where('kost_id', $kostMilik->id)->first();
        $this->patchJson('/api/v1/owner/rooms/'.$roomMilik->id, ['price' => '850000.00', 'price_per_day' => '85000.00'])
            ->assertOk()
            ->assertJsonPath('data.price', '850000.00')
            ->assertJsonPath('data.price_per_day', '85000.00');

        $this->deleteJson('/api/v1/owner/rooms/'.$roomMilik->id)
            ->assertNoContent();
    }

    public function test_pemilik_only_sees_bookings_for_own_rooms(): void
    {
        $pemilik1 = User::factory()->pemilik()->create();
        $pemilik2 = User::factory()->pemilik()->create();
        $penyewa = User::factory()->penyewa()->create();
        $roomMilik = $this->makeRoom($this->makeKost($pemilik1, 'Kost Satu'));
        $roomLain = $this->makeRoom($this->makeKost($pemilik2, 'Kost Dua'));

        Booking::create([
            'room_id' => $roomMilik->id, 'user_id' => $penyewa->id,
            'booking_date' => now()->toDateString(),
            'start_date' => now()->addDays(7)->toDateString(),
            'end_date' => now()->addDays(37)->toDateString(),
            'status' => 'pending',
        ]);
        Booking::create([
            'room_id' => $roomLain->id, 'user_id' => $penyewa->id,
            'booking_date' => now()->toDateString(),
            'start_date' => now()->addDays(7)->toDateString(),
            'end_date' => now()->addDays(37)->toDateString(),
            'status' => 'confirmed',
        ]);

        Sanctum::actingAs($pemilik1, ['role:pemilik']);

        $this->getJson('/api/v1/owner/bookings')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.room_id', $roomMilik->id);
    }

    public function test_non_pemilik_and_guest_are_rejected(): void
    {
        $this->getJson('/api/v1/owner/kosts')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'unauthenticated');

        $penyewa = User::factory()->penyewa()->create();
        Sanctum::actingAs($penyewa, ['role:penyewa']);

        $this->getJson('/api/v1/owner/kosts')
            ->assertForbidden()
            ->assertJsonPath('code', 'forbidden');
    }
}
