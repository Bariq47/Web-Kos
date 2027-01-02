<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Kost;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiBookingTest extends TestCase
{
    use RefreshDatabase;

    private function makeRoom(bool $available = true): Room
    {
        $owner = User::factory()->pemilik()->create();
        $kost = Kost::create([
            'name' => 'Kost Booking API',
            'address' => 'Jl. API',
            'description' => 'Deskripsi',
            'owner_id' => $owner->id,
        ]);

        return Room::create([
            'kost_id' => $kost->id,
            'room_name' => 'Kamar API',
            'price' => 750000,
            'price_per_day' => 100000,
            'availability' => $available,
            'description' => 'Kamar',
        ]);
    }

    private function makeBooking(User $penyewa, Room $room, string $status = 'pending'): Booking
    {
        return Booking::create([
            'room_id' => $room->id,
            'user_id' => $penyewa->id,
            'booking_date' => now()->toDateString(),
            'start_date' => now()->addDays(7)->toDateString(),
            'end_date' => now()->addDays(37)->toDateString(),
            'rental_type' => 'monthly',
            'total_price' => 750000,
            'status' => $status,
        ]);
    }

    public function test_penyewa_can_create_booking(): void
    {
        $penyewa = User::factory()->penyewa()->create();
        $room = $this->makeRoom();
        Sanctum::actingAs($penyewa, ['role:penyewa']);

        $this->postJson('/api/v1/bookings', [
            'room_id' => $room->id,
            'start_date' => now()->addDays(7)->toDateString(),
            'rental_type' => 'monthly',
            'duration_months' => 1,
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.user_id', $penyewa->id)
            ->assertJsonPath('data.room_id', $room->id)
            ->assertJsonPath('data.rental_type', 'monthly')
            ->assertJsonPath('data.total_price', '750000.00');

        $this->assertDatabaseHas('bookings', [
            'room_id' => $room->id,
            'user_id' => $penyewa->id,
            'status' => 'pending',
            'rental_type' => 'monthly',
            'total_price' => '750000.00',
        ]);
    }

    public function test_booking_unavailable_room_and_invalid_dates_are_422(): void
    {
        $penyewa = User::factory()->penyewa()->create();
        $fullRoom = $this->makeRoom(false);
        Sanctum::actingAs($penyewa, ['role:penyewa']);

        $this->postJson('/api/v1/bookings', [
            'room_id' => $fullRoom->id,
            'start_date' => now()->addDays(7)->toDateString(),
            'end_date' => now()->addDays(37)->toDateString(),
            'rental_type' => 'monthly',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors('room_id');

        $this->postJson('/api/v1/bookings', [
            'room_id' => $this->makeRoom()->id,
            'start_date' => now()->addDays(7)->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
            'rental_type' => 'monthly',
        ])->assertUnprocessable()->assertJsonValidationErrors('end_date');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_penyewa_only_sees_own_bookings(): void
    {
        $penyewa = User::factory()->penyewa()->create();
        $lain = User::factory()->penyewa()->create();
        $room = $this->makeRoom();
        $own = $this->makeBooking($penyewa, $room);
        $this->makeBooking($lain, $room);
        Sanctum::actingAs($penyewa, ['role:penyewa']);

        $this->getJson('/api/v1/bookings')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $own->id);

        $otherBooking = Booking::where('user_id', $lain->id)->first();
        $this->getJson('/api/v1/bookings/'.$otherBooking->id)
            ->assertNotFound()
            ->assertJsonPath('code', 'not_found');
    }

    public function test_penyewa_can_update_dates_only_when_pending(): void
    {
        $penyewa = User::factory()->penyewa()->create();
        $room = $this->makeRoom();
        $pending = $this->makeBooking($penyewa, $room, 'pending');
        $confirmed = $this->makeBooking($penyewa, $room, 'confirmed');
        Sanctum::actingAs($penyewa, ['role:penyewa']);

        $this->patchJson('/api/v1/bookings/'.$pending->id, [
            'start_date' => now()->addDays(10)->toDateString(),
            'rental_type' => 'monthly',
            'duration_months' => 1,
        ])
            ->assertOk()
            ->assertJsonPath('data.start_date', now()->addDays(10)->toDateString())
            ->assertJsonPath('data.rental_type', 'monthly')
            ->assertJsonPath('data.total_price', '750000.00');

        $this->patchJson('/api/v1/bookings/'.$confirmed->id, [
            'start_date' => now()->addDays(10)->toDateString(),
            'end_date' => now()->addDays(40)->toDateString(),
        ])
            ->assertStatus(409)
            ->assertJsonPath('code', 'invalid_state');
    }

    public function test_penyewa_can_create_daily_booking_with_calculated_total(): void
    {
        $penyewa = User::factory()->penyewa()->create();
        $room = $this->makeRoom();
        Sanctum::actingAs($penyewa, ['role:penyewa']);

        $this->postJson('/api/v1/bookings', [
            'room_id' => $room->id,
            'start_date' => now()->addDays(7)->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
            'rental_type' => 'daily',
        ])
            ->assertCreated()
            ->assertJsonPath('data.rental_type', 'daily')
            ->assertJsonPath('data.total_price', '300000.00');

        $this->assertDatabaseHas('bookings', [
            'room_id' => $room->id,
            'rental_type' => 'daily',
            'total_price' => '300000.00',
        ]);
    }

    public function test_daily_booking_requires_daily_price(): void
    {
        $penyewa = User::factory()->penyewa()->create();
        $room = $this->makeRoom();
        $room->update(['price_per_day' => null]);
        Sanctum::actingAs($penyewa, ['role:penyewa']);

        $this->postJson('/api/v1/bookings', [
            'room_id' => $room->id,
            'start_date' => now()->addDays(7)->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
            'rental_type' => 'daily',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('rental_type');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_update_recalculates_total_when_rental_type_changes(): void
    {
        $penyewa = User::factory()->penyewa()->create();
        $room = $this->makeRoom();
        $pending = $this->makeBooking($penyewa, $room, 'pending');
        Sanctum::actingAs($penyewa, ['role:penyewa']);

        $this->patchJson('/api/v1/bookings/'.$pending->id, [
            'start_date' => now()->addDays(7)->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
            'rental_type' => 'daily',
        ])
            ->assertOk()
            ->assertJsonPath('data.rental_type', 'daily')
            ->assertJsonPath('data.total_price', '300000.00');
    }

    public function test_monthly_booking_sets_end_date_from_duration_months(): void
    {
        $penyewa = User::factory()->penyewa()->create();
        $room = $this->makeRoom();
        Sanctum::actingAs($penyewa, ['role:penyewa']);

        $start = now()->addDays(7)->startOfDay();

        $this->postJson('/api/v1/bookings', [
            'room_id' => $room->id,
            'start_date' => $start->toDateString(),
            'rental_type' => 'monthly',
            'duration_months' => 6,
        ])
            ->assertCreated()
            ->assertJsonPath('data.rental_type', 'monthly')
            ->assertJsonPath('data.total_price', '4500000.00')
            ->assertJsonPath('data.end_date', $start->copy()->addMonthsNoOverflow(6)->subDay()->toDateString());
    }

    public function test_monthly_booking_rejects_duration_outside_1_to_12_months(): void
    {
        $penyewa = User::factory()->penyewa()->create();
        $room = $this->makeRoom();
        Sanctum::actingAs($penyewa, ['role:penyewa']);

        $this->postJson('/api/v1/bookings', [
            'room_id' => $room->id,
            'start_date' => now()->addDays(7)->toDateString(),
            'rental_type' => 'monthly',
            'duration_months' => 13,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('duration_months');

        $this->postJson('/api/v1/bookings', [
            'room_id' => $room->id,
            'start_date' => now()->addDays(7)->toDateString(),
            'rental_type' => 'monthly',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('duration_months');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_monthly_booking_ignores_short_client_end_date_and_uses_duration(): void
    {
        $penyewa = User::factory()->penyewa()->create();
        $room = $this->makeRoom();
        Sanctum::actingAs($penyewa, ['role:penyewa']);

        $start = now()->addDays(7)->startOfDay();

        // Client sends a 3-day end_date, but monthly mode derives the end
        // date from duration_months (start + 1 month - 1 day) instead of
        // trusting that short end_date.
        $this->postJson('/api/v1/bookings', [
            'room_id' => $room->id,
            'start_date' => $start->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
            'rental_type' => 'monthly',
            'duration_months' => 1,
        ])
            ->assertCreated()
            ->assertJsonPath('data.total_price', '750000.00')
            ->assertJsonPath('data.end_date', $start->copy()->addMonthsNoOverflow(1)->subDay()->toDateString());
    }

    public function test_penyewa_can_cancel_booking_once(): void
    {
        $penyewa = User::factory()->penyewa()->create();
        $booking = $this->makeBooking($penyewa, $this->makeRoom(), 'confirmed');
        Sanctum::actingAs($penyewa, ['role:penyewa']);

        $this->deleteJson('/api/v1/bookings/'.$booking->id)
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'cancelled']);

        $this->deleteJson('/api/v1/bookings/'.$booking->id)
            ->assertStatus(409)
            ->assertJsonPath('code', 'invalid_state');
    }

    public function test_non_penyewa_role_and_guest_cannot_book(): void
    {
        $room = $this->makeRoom();
        $payload = [
            'room_id' => $room->id,
            'start_date' => now()->addDays(7)->toDateString(),
            'end_date' => now()->addDays(37)->toDateString(),
        ];

        $this->postJson('/api/v1/bookings', $payload)
            ->assertUnauthorized()
            ->assertJsonPath('code', 'unauthenticated');

        $pemilik = User::factory()->pemilik()->create();
        Sanctum::actingAs($pemilik, ['role:pemilik']);

        $this->postJson('/api/v1/bookings', $payload)
            ->assertForbidden()
            ->assertJsonPath('code', 'forbidden');
    }

    public function test_wishlist_toggle_and_list_only_own(): void
    {
        $penyewa = User::factory()->penyewa()->create();
        $lain = User::factory()->penyewa()->create();
        $room = $this->makeRoom();
        Sanctum::actingAs($penyewa, ['role:penyewa']);

        $this->postJson('/api/v1/wishlists/toggle', ['room_id' => $room->id])
            ->assertOk()
            ->assertJsonPath('data.wishlisted', true);

        $this->getJson('/api/v1/wishlists')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.room_id', $room->id);

        $this->postJson('/api/v1/wishlists/toggle', ['room_id' => $room->id])
            ->assertOk()
            ->assertJsonPath('data.wishlisted', false);

        $this->getJson('/api/v1/wishlists')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        Sanctum::actingAs($lain, ['role:penyewa']);
        $this->getJson('/api/v1/wishlists')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        $this->postJson('/api/v1/wishlists/toggle', ['room_id' => 99999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('room_id');
    }
}
