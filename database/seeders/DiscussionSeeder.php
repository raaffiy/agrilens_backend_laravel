<?php

namespace Database\Seeders;

use App\Models\Discussion;
use Illuminate\Database\Seeder;

class DiscussionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $discussions = [
            [
                'content' => 'Bagaimana cara mengatasi daun cabai yang keriting akibat serangan hama kutu daun?',
                'answer' => 'Gunakan semprotan ekstrak bawang putih atau minyak nimba secara rutin pada pagi/sore hari, dan pangkas bagian daun yang terserang parah agar tidak menyebar.',
            ],
            [
                'content' => 'Kapan waktu terbaik memberikan pupuk organik cair pada tanaman sayur di polybag?',
                'answer' => 'Waktu terbaik adalah pagi hari antara pukul 06.00–08.00 atau sore hari setelah pukul 16.00 saat stomata daun terbuka dan penguapan rendah.',
            ],
            [
                'content' => 'Berapa jarak tanam ideal untuk budidaya jagung manis di lahan terbuka?',
                'answer' => null,
            ],
        ];

        if (Discussion::count() === 0) {
            foreach ($discussions as $item) {
                Discussion::create($item);
            }
        }
    }
}
