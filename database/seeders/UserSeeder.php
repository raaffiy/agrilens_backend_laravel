<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();

        $this->upsertUser(
            email: 'mraafi122@gmail.com',
            nama: 'rapi',
            role: 'admin',
            phone: '081234567890',
            passwordHash: '$2y$12$e.OmpBXh1M2snpb2vLIaZOoRFzLlGn8PLT7Hj6MnadRUhZ5m0U/l6',
            timestamp: $now
        );

        $this->upsertUser(
            email: 'seller@agrilens.test',
            nama: 'Kebun Hijau Nusantara',
            role: 'seller',
            phone: '081298765432',
            passwordHash: Hash::make('password123'),
            timestamp: $now
        );

        $this->upsertUser(
            email: 'buyer@agrilens.test',
            nama: 'Budi Pembeli',
            role: 'buyer',
            phone: '081355551234',
            passwordHash: Hash::make('password123'),
            timestamp: $now
        );
    }

    private function upsertUser(
        string $email,
        string $nama,
        string $role,
        string $phone,
        string $passwordHash,
        $timestamp
    ): void {
        $existing = DB::table('users')->where('email', $email)->first();

        if ($existing) {
            DB::table('users')
                ->where('id', $existing->id)
                ->update([
                    'nama' => $nama,
                    'role' => $role,
                    'phone' => $phone,
                    'password' => $passwordHash,
                    'is_active' => true,
                    'updated_at' => $timestamp,
                ]);
        } else {
            DB::table('users')->insert([
                'nama' => $nama,
                'email' => $email,
                'role' => $role,
                'phone' => $phone,
                'password' => $passwordHash,
                'is_active' => true,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
        }
    }
}
