<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed login accounts.
     *
     * Registration always creates `penyewa` users, so the admin account
     * can only come from this seeder (or a manual DB update). Idempotent:
     * re-running does not duplicate rows or reset existing passwords.
     *
     * Demo credentials (override via ADMIN_* / PENYEWA_* / PEMILIK*_*
     * env vars, and change the passwords outside local development):
     *  - admin:    admin@tubesframework.test / password
     *  - penyewa:  penyewa@tubesframework.test / password
     *  - pemilik1: pemilik1@tubesframework.test / password
     *  - pemilik2: pemilik2@tubesframework.test / password
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@tubesframework.test')],
            [
                'username' => env('ADMIN_USERNAME', 'admin'),
                'password' => Hash::make(env('ADMIN_PASSWORD', 'password')),
                'role' => 'admin',
            ]
        );

        User::firstOrCreate(
            ['email' => env('PENYEWA_EMAIL', 'penyewa@tubesframework.test')],
            [
                'username' => env('PENYEWA_USERNAME', 'penyewa'),
                'password' => Hash::make(env('PENYEWA_PASSWORD', 'password')),
                'role' => 'penyewa',
            ]
        );

        // Two pemilik accounts so ownership scoping (a pemilik only sees
        // his own kosts) can actually be demonstrated/tested. Public
        // registration never creates pemilik users — admins do.
        User::firstOrCreate(
            ['email' => env('PEMILIK1_EMAIL', 'pemilik1@tubesframework.test')],
            [
                'username' => env('PEMILIK1_USERNAME', 'pemilik1'),
                'password' => Hash::make(env('PEMILIK1_PASSWORD', 'password')),
                'role' => 'pemilik',
            ]
        );

        User::firstOrCreate(
            ['email' => env('PEMILIK2_EMAIL', 'pemilik2@tubesframework.test')],
            [
                'username' => env('PEMILIK2_USERNAME', 'pemilik2'),
                'password' => Hash::make(env('PEMILIK2_PASSWORD', 'password')),
                'role' => 'pemilik',
            ]
        );
    }
}
