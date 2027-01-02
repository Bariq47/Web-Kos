<?php

namespace Tests\Feature;

use App\Models\Kost;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiKatalogTest extends TestCase
{
    use RefreshDatabase;

    private function makeKost(string $name, ?string $photo = null): Kost
    {
        $owner = User::factory()->pemilik()->create();

        $kost = Kost::create([
            'name' => $name,
            'address' => 'Jl. Katalog',
            'description' => 'Deskripsi katalog',
            'owner_id' => $owner->id,
            'encrypted_photoname' => $photo,
        ]);

        Room::create([
            'kost_id' => $kost->id,
            'room_name' => 'Kamar Tersedia',
            'price' => 750000,
            'availability' => true,
            'description' => 'Tersedia',
        ]);

        Room::create([
            'kost_id' => $kost->id,
            'room_name' => 'Kamar Penuh',
            'price' => 500000,
            'availability' => false,
            'description' => 'Penuh',
        ]);

        return $kost;
    }

    public function test_list_kosts_is_public_and_paginated(): void
    {
        $this->makeKost('Kost Melati');
        $this->makeKost('Kost Anggrek');

        $this->getJson('/api/v1/kosts')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.name', 'Kost Melati')
            ->assertJsonPath('data.0.rooms.0.room_name', 'Kamar Tersedia')
            ->assertJsonPath('data.0.rooms.0.price', '750000.00')
            ->assertJsonPath('data.0.photo_url', null)
            ->assertJsonMissingPath('data.0.encrypted_photoname');
    }

    public function test_list_kosts_can_be_searched(): void
    {
        $this->makeKost('Kost Melati');
        $this->makeKost('Kost Anggrek');

        $this->getJson('/api/v1/kosts?search=Anggrek')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Kost Anggrek');
    }

    public function test_list_kosts_search_ignores_case_and_matches_address(): void
    {
        $this->makeKost('Kost Melati');
        $this->makeKost('Kost Anggrek');

        $this->getJson('/api/v1/kosts?search=anggrek')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Kost Anggrek');

        $this->getJson('/api/v1/kosts?search=ANGGREK')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Kost Anggrek');

        // Address is 'Jl. Katalog' for both kosts created above.
        $this->getJson('/api/v1/kosts?search=katalog')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);
    }

    public function test_detail_kost_includes_rooms_and_photo_url(): void
    {
        $kost = $this->makeKost('Kost Berfoto', 'foto123.jpg');

        $response = $this->getJson('/api/v1/kosts/'.$kost->id)
            ->assertOk()
            ->assertJsonPath('data.name', 'Kost Berfoto')
            ->assertJsonCount(2, 'data.rooms');

        // asset() may be absolute (real HTTP) or a path (test env) — both
        // must point at the stored photo.
        $this->assertStringEndsWith(
            '/storage/files/DocumentPhotoKost/foto123.jpg',
            $response->json('data.photo_url')
        );
    }

    public function test_detail_kost_not_found_uses_code_format(): void
    {
        $this->getJson('/api/v1/kosts/99999')
            ->assertNotFound()
            ->assertJsonPath('code', 'not_found');
    }

    public function test_list_rooms_can_be_filtered_by_kost_and_availability(): void
    {
        $kostA = $this->makeKost('Kost A');
        $kostB = $this->makeKost('Kost B');

        $this->getJson('/api/v1/rooms?kost_id='.$kostA->id)
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->getJson('/api/v1/rooms?available=true')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.availability', true);

        $this->getJson('/api/v1/rooms?kost_id='.$kostB->id.'&available=false')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.room_name', 'Kamar Penuh');
    }
}
