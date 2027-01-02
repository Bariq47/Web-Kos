<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Kost;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;

class KostSeeder extends Seeder
{
    /**
     * Seed demo kosts, their rooms, and one sample booking.
     *
     * Idempotent (updateOrCreate on natural keys), so the Docker
     * entrypoint can safely run `db:seed` on every container start.
     */
    public function run(): void
    {
        $data = [
            [
                'name' => 'Kost Melati',
                'address' => 'Jl. Melati No. 10, Bandung',
                'description' => 'Kost nyaman dekat kampus, WiFi kencang, dapur bersama.',
                'rooms' => [
                    ['room_name' => 'Kamar A1', 'price' => 750000, 'price_per_day' => 40000, 'availability' => true, 'description' => 'Kasur single, lemari, kipas angin.'],
                    ['room_name' => 'Kamar A2', 'price' => 750000, 'price_per_day' => 40000, 'availability' => false, 'description' => 'Kasur single, lemari, kipas angin.'],
                    ['room_name' => 'Kamar A3', 'price' => 950000, 'price_per_day' => 50000, 'availability' => true, 'description' => 'Kasur single + meja belajar, AC.'],
                ],
            ],
            [
                'name' => 'Kost Anggrek',
                'address' => 'Jl. Anggrek No. 5, Jakarta Selatan',
                'description' => 'Kost eksklusif dengan keamanan 24 jam dan laundry.',
                'rooms' => [
                    ['room_name' => 'Kamar B1', 'price' => 1500000, 'price_per_day' => 75000, 'availability' => true, 'description' => 'AC, kamar mandi dalam, kasur queen.'],
                    ['room_name' => 'Kamar B2', 'price' => 1500000, 'price_per_day' => 75000, 'availability' => true, 'description' => 'AC, kamar mandi dalam, kasur queen.'],
                ],
            ],
            [
                'name' => 'Kost Mawar',
                'address' => 'Jl. Mawar No. 21, Yogyakarta',
                'description' => 'Kost sederhana dan terjangkau untuk mahasiswa.',
                'rooms' => [
                    ['room_name' => 'Kamar C1', 'price' => 500000, 'price_per_day' => 30000, 'availability' => true, 'description' => 'Kasur single, lemari, ventilasi baik.'],
                    ['room_name' => 'Kamar C2', 'price' => 600000, 'price_per_day' => 35000, 'availability' => true, 'description' => 'Kasur single, lemari, meja belajar.'],
                ],
            ],
        ];

        $firstRoom = null;

        // Kost Melati & Mawar milik pemilik1, Kost Anggrek milik pemilik2,
        // supaya scoping per-pemilik bisa dibuktikan.
        $ownerByKost = [
            'Kost Melati' => env('PEMILIK1_EMAIL', 'pemilik1@tubesframework.test'),
            'Kost Anggrek' => env('PEMILIK2_EMAIL', 'pemilik2@tubesframework.test'),
            'Kost Mawar' => env('PEMILIK1_EMAIL', 'pemilik1@tubesframework.test'),
        ];

        foreach ($data as $item) {
            $ownerId = User::where('email', $ownerByKost[$item['name']] ?? '')->value('id');

            $kost = Kost::updateOrCreate(
                ['name' => $item['name']],
                [
                    'address' => $item['address'],
                    'description' => $item['description'],
                    'owner_id' => $ownerId,
                ]
            );

            foreach ($item['rooms'] as $roomData) {
                $room = Room::updateOrCreate(
                    ['kost_id' => $kost->id, 'room_name' => $roomData['room_name']],
                    [
                        'price' => $roomData['price'],
                        'price_per_day' => $roomData['price_per_day'],
                        'availability' => $roomData['availability'],
                        'description' => $roomData['description'],
                    ]
                );

                $firstRoom ??= $room;
            }
        }

        // One sample booking so the penyewa demo account has activity in
        // bookings/payments-related tables even though no UI reads it yet.
        $penyewa = User::where('email', env('PENYEWA_EMAIL', 'penyewa@tubesframework.test'))->first();

        if ($penyewa && $firstRoom) {
            Booking::updateOrCreate(
                [
                    'room_id' => $firstRoom->id,
                    'user_id' => $penyewa->id,
                    'booking_date' => now()->toDateString(),
                ],
                [
                    'start_date' => now()->addDays(7)->toDateString(),
                    'end_date' => now()->addMonths(1)->addDays(7)->toDateString(),
                    'rental_type' => 'monthly',
                    'total_price' => $firstRoom->price,
                    'status' => 'confirmed',
                ]
            );
        }
    }
}
