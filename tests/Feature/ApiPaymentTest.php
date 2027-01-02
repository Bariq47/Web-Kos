<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Kost;
use App\Models\Payment;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function makeBooking(User $penyewa, string $status = 'confirmed'): Booking
    {
        $owner = User::factory()->pemilik()->create();
        $kost = Kost::create([
            'name' => 'Kost Payment API',
            'address' => 'Jl. Payment',
            'description' => 'Deskripsi',
            'owner_id' => $owner->id,
        ]);
        $room = Room::create([
            'kost_id' => $kost->id,
            'room_name' => 'Kamar Payment',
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
            'rental_type' => 'monthly',
            'total_price' => 750000,
            'status' => $status,
        ]);
    }

    public function test_penyewa_can_pay_confirmed_booking_and_invoice_is_created_pending(): void
    {
        $penyewa = User::factory()->penyewa()->create();
        $booking = $this->makeBooking($penyewa, 'confirmed');
        Sanctum::actingAs($penyewa, ['role:penyewa']);

        $this->postJson('/api/v1/bookings/'.$booking->id.'/payments', [
            'amount' => '1.00',
        ])
            ->assertCreated()
            ->assertJsonPath('data.booking_id', $booking->id)
            ->assertJsonPath('data.amount', '750000.00')
            ->assertJsonPath('data.status', 'pending');

        $this->assertDatabaseHas('payments', [
            'booking_id' => $booking->id,
            'amount' => '750000.00',
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('invoices', [
            'payment_id' => Payment::first()->id,
            'amount' => '750000.00',
            'status' => 'pending',
        ]);
    }

    public function test_payment_requires_confirmed_booking(): void
    {
        $penyewa = User::factory()->penyewa()->create();
        $pending = $this->makeBooking($penyewa, 'pending');
        $cancelled = $this->makeBooking($penyewa, 'cancelled');
        Sanctum::actingAs($penyewa, ['role:penyewa']);

        $this->postJson('/api/v1/bookings/'.$pending->id.'/payments', ['amount' => '750000.00'])
            ->assertStatus(409)
            ->assertJsonPath('code', 'invalid_state');

        $this->postJson('/api/v1/bookings/'.$cancelled->id.'/payments', ['amount' => '750000.00'])
            ->assertStatus(409)
            ->assertJsonPath('code', 'invalid_state');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_payment_requires_booking_total_price(): void
    {
        $penyewa = User::factory()->penyewa()->create();
        $booking = $this->makeBooking($penyewa, 'confirmed');
        $booking->update(['total_price' => null]);
        Sanctum::actingAs($penyewa, ['role:penyewa']);

        $this->postJson('/api/v1/bookings/'.$booking->id.'/payments', [])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'validation_failed');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_penyewa_only_sees_payments_of_own_booking(): void
    {
        $penyewa = User::factory()->penyewa()->create();
        $lain = User::factory()->penyewa()->create();
        $booking = $this->makeBooking($penyewa, 'confirmed');
        Payment::create([
            'booking_id' => $booking->id,
            'amount' => 750000,
            'status' => 'pending',
        ]);

        Sanctum::actingAs($lain, ['role:penyewa']);
        $this->getJson('/api/v1/bookings/'.$booking->id.'/payments')
            ->assertNotFound()
            ->assertJsonPath('code', 'not_found');

        Sanctum::actingAs($penyewa, ['role:penyewa']);
        $this->getJson('/api/v1/bookings/'.$booking->id.'/payments')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.amount', '750000.00');
    }

    public function test_admin_can_list_payments(): void
    {
        $penyewa = User::factory()->penyewa()->create();
        $booking = $this->makeBooking($penyewa, 'confirmed');
        Payment::create(['booking_id' => $booking->id, 'amount' => 750000, 'status' => 'pending']);
        Payment::create(['booking_id' => $booking->id, 'amount' => 100000, 'status' => 'completed']);

        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin, ['role:admin']);

        $this->getJson('/api/v1/admin/payments')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->getJson('/api/v1/admin/payments?status=pending')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.status', 'pending');

        // Non-admin tidak boleh mengakses daftar pembayaran.
        Sanctum::actingAs($penyewa, ['role:penyewa']);
        $this->getJson('/api/v1/admin/payments')
            ->assertForbidden()
            ->assertJsonPath('code', 'forbidden');
    }

    public function test_admin_verifies_payment_and_invoice_becomes_paid(): void
    {
        $penyewa = User::factory()->penyewa()->create();
        $booking = $this->makeBooking($penyewa, 'confirmed');
        $payment = Payment::create([
            'booking_id' => $booking->id,
            'amount' => 750000,
            'status' => 'pending',
        ]);
        $payment->invoice()->create([
            'invoice_date' => now(),
            'amount' => 750000,
            'status' => 'pending',
        ]);

        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin, ['role:admin']);

        $this->postJson('/api/v1/admin/payments/'.$payment->id.'/verify')
            ->assertOk()
            ->assertJsonPath('data.status', 'completed');

        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => 'completed']);
        $this->assertDatabaseHas('invoices', ['payment_id' => $payment->id, 'status' => 'paid']);

        $this->postJson('/api/v1/admin/payments/'.$payment->id.'/verify')
            ->assertStatus(409)
            ->assertJsonPath('code', 'invalid_state');
    }

    public function test_payment_role_guards(): void
    {
        $penyewa = User::factory()->penyewa()->create();
        $booking = $this->makeBooking($penyewa, 'confirmed');

        $this->postJson('/api/v1/bookings/'.$booking->id.'/payments', ['amount' => '750000.00'])
            ->assertUnauthorized()
            ->assertJsonPath('code', 'unauthenticated');

        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin, ['role:admin']);
        $this->postJson('/api/v1/bookings/'.$booking->id.'/payments', ['amount' => '750000.00'])
            ->assertForbidden()
            ->assertJsonPath('code', 'forbidden');

        $this->postJson('/api/v1/admin/payments/99999/verify')
            ->assertNotFound()
            ->assertJsonPath('code', 'not_found');
    }
}
