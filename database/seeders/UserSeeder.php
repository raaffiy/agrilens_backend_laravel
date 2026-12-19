<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();
        $existing = DB::table('users')->where('email', 'mraafi122@gmail.com')->first();

        if ($existing) {
            DB::table('users')
                ->where('id', $existing->id)
                ->update([
                    'nama' => 'rapi',
                    'password' => '$2y$12$e.OmpBXh1M2snpb2vLIaZOoRFzLlGn8PLT7Hj6MnadRUhZ5m0U/l6',
                    'updated_at' => $now,
                ]);
        } else {
            DB::table('users')->insert([
                'nama' => 'rapi',
                'email' => 'mraafi122@gmail.com',
                'password' => '$2y$12$e.OmpBXh1M2snpb2vLIaZOoRFzLlGn8PLT7Hj6MnadRUhZ5m0U/l6',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
