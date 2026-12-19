<?php

namespace Database\Seeders;

use App\Models\Module;
use App\Models\User;
use Illuminate\Database\Seeder;

class ModuleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminId = User::where('email', 'mraafi122@gmail.com')->value('id');

        $modules = [
            [
                'user_id' => $adminId,
                'image' => '/uploads/modules/img_1780051235867_sdlq2vl27x9.png',
                'title' => 'Cabai',
                'category' => 'Panduan Menanam',
                'short_desc' => 'Dari biji hingga panen melimpah. Kuasai semua langkah penting untuk menumbuhkan cabai yang sehat dan produktif di kebun Anda.',
                'long_desc' => 'Cabai merupakan tanaman buah yang banyak digunakan sebagai bumbu masakan di Indonesia. Cabai memiliki tingkat nilai ekonomi tinggi dan cocok ditanam di pekarangan, polybag, maupun lahan.',
                'benefits' => "Berikut beberapa manfaat utama cabai:\n• Kaya vitamin C dan antioksidan.\n• Mengandung kapsaisin yang mendukung metabolisme tubuh.\n• Bernilai ekonomi tinggi dan mudah dibudidayakan di polybag atau lahan.",
                'planting_steps' => "Berikut langkah-langkah budidaya cabai yang dapat dilakukan:\n1. Pilih benih cabai berkualitas dan semai di media tanam gembur.\n2. Olah tanah atau siapkan polybag dengan campuran tanah, kompos, dan sekam.\n3. Pindahkan bibit setelah berdaun 4–5 helai.\n4. Lakukan penyiraman secara rutin pagi atau sore.\n5. Berikan pupuk dasar dan pupuk susulan secara berkala.\n6. Kendalikan gulma dan hama secara teratur.\n7. Panen buah cabai saat warna merah merata.",
                'care_tips' => 'Hindari penyiraman berlebih karena tanah terlalu basah bisa menyebabkan akar membusuk. Letakkan tanaman di tempat yang mendapat sinar matahari 6–8 jam sehari untuk hasil terbaik.',
            ],
            [
                'user_id' => $adminId,
                'image' => '/uploads/modules/img_1780051873665_r7alnsodm1k.png',
                'title' => 'Pisang',
                'category' => 'Panduan Menanam',
                'short_desc' => 'Pisang adalah tanaman buah tropis bernilai gizi tinggi yang mudah dibudidayakan di pekarangan maupun lahan perkebunan.',
                'long_desc' => 'Pisang merupakan komoditas buah unggulan di Indonesia yang dapat tumbuh sepanjang tahun. Tanaman ini membutuhkan tanah yang gembur, kaya bahan organik, dan memiliki drainase yang baik agar tumbuh optimal hingga masa panen.',
                'benefits' => "Berikut beberapa manfaat utama pisang:\n• Sumber kalium dan energi alami yang baik.\n• Mengandung serat pangan untuk kesehatan pencernaan.\n• Kaya vitamin B6 dan vitamin C.\n• Seluruh bagian tanaman bermanfaat mulai dari buah, daun, hingga jantung pisang.",
                'planting_steps' => "Berikut langkah-langkah budidaya pisang yang dapat dilakukan:\n1. Pilih bibit anakan pisang yang sehat dan bebas penyakit.\n2. Buat lubang tanam ukuran 50x50x50 cm dan campurkan pupuk kandang.\n3. Tanam bibit dengan posisi tegak lalu padatkan tanah di sekitarnya.\n4. Lakukan penyiraman secukupnya pada masa awal tanam.\n5. Bersihkan gulma dan pangkas daun kering secara berkala.\n6. Berikan pemupukan susulan setiap 3 bulan.\n7. Panen saat buah mulai berisi penuh dan sudut buah membulat.",
                'care_tips' => 'Jaga jumlah anakan dalam satu rumpun (maksimal 2–3 batang produktif) agar nutrisi terfokus pada pembentukan tandan buah yang besar dan berkualitas.',
            ],
            [
                'user_id' => $adminId,
                'image' => '/uploads/modules/img_1780051905652_3wlnjb6rrb2.png',
                'title' => 'Jagung',
                'category' => 'Panduan Menanam',
                'short_desc' => 'Jagung adalah tanaman pangan yang menghasilkan biji sebagai sumber karbohidrat, pakan ternak, dan bahan baku industri.',
                'long_desc' => 'Jagung merupakan salah satu komoditas pertanian penting di Indonesia. Tanaman ini dapat tumbuh pada berbagai jenis tanah dan memiliki masa panen relatif singkat, sekitar 90–120 hari setelah tanam. Selain digunakan sebagai bahan makanan pokok di beberapa daerah, jagung juga dimanfaatkan sebagai bahan baku industri makanan, pakan ternak, dan bioenergi.',
                'benefits' => "Berikut beberapa manfaat utama jagung:\n• Sumber karbohidrat yang baik.\n• Mengandung serat yang membantu pencernaan.\n• Kaya vitamin B dan antioksidan.\n• Digunakan sebagai pakan ternak.\n• Menjadi bahan baku berbagai produk makanan dan industri.",
                'planting_steps' => "Berikut langkah-langkah budidaya jagung yang dapat dilakukan:\n1. Pilih benih jagung berkualitas.\n2. Olah tanah dan buat bedengan jika diperlukan.\n3. Tanam benih dengan jarak tanam yang sesuai.\n4. Lakukan penyiraman secara rutin.\n5. Berikan pupuk dasar dan pupuk susulan.\n6. Kendalikan gulma dan hama secara berkala.\n7. Panen saat tongkol matang dan biji mengeras.",
                'care_tips' => 'Untuk mendapatkan hasil panen jagung yang optimal, tanaman perlu dirawat secara rutin sejak masa pertumbuhan awal hingga panen. Pastikan tanaman memperoleh sinar matahari yang cukup karena jagung membutuhkan cahaya penuh untuk tumbuh dengan baik.',
            ],
            [
                'user_id' => $adminId,
                'image' => 'https://youtu.be/YRHcpHWtf6A?si=4cMn3_I4v7X6EzbJ',
                'title' => 'Pupuk Kompos dari Daun Kering',
                'category' => 'Panduan Membuat Pupuk',
                'short_desc' => '',
                'long_desc' => 'Pupuk kompos dari daun kering merupakan pupuk organik yang dibuat melalui proses penguraian bahan-bahan alami oleh mikroorganisme. Kompos ini bermanfaat untuk meningkatkan kesuburan tanah, memperbaiki struktur tanah, meningkatkan daya serap air, serta menyediakan unsur hara yang dibutuhkan tanaman. Pembuatan pupuk kompos dari daun kering juga membantu mengurangi limbah organik di lingkungan dan mendukung pertanian yang ramah lingkungan.',
                'benefits' => "Ingredients (Bahan-bahan)\n• 5 kg daun kering\n• 1 kg tanah humus atau kompos jadi (sebagai starter)\n• 500 ml larutan EM4\n• 500 gram gula merah yang telah dilarutkan dalam 5 liter air\n• Air secukupnya untuk menjaga kelembapan\n• Sisa sayuran atau sampah organik dapur (opsional)",
                'planting_steps' => "Making Steps (Langkah Pembuatan)\n1. Kumpulkan daun kering dan cacah menjadi ukuran yang lebih kecil agar proses penguraian lebih cepat.\n2. Campurkan daun kering dengan tanah humus atau kompos jadi sebagai sumber mikroorganisme.\n3. Larutkan gula merah ke dalam air, kemudian campurkan dengan EM4 hingga merata.\n4. Siram larutan EM4 ke campuran daun secara perlahan sambil diaduk hingga kelembapannya cukup (tidak terlalu basah dan tidak terlalu kering).\n5. Masukkan campuran ke dalam ember atau tong komposter.\n6. Tutup wadah menggunakan terpal atau penutup yang masih memungkinkan sirkulasi udara.\n7. Aduk kompos setiap 3–5 hari sekali untuk menjaga pasokan oksigen dan mempercepat proses fermentasi.\n8. Jaga kelembapan kompos dengan menambahkan sedikit air jika terlalu kering.\n9. Setelah 4–8 minggu, kompos akan berubah warna menjadi cokelat kehitaman, bertekstur remah, dan tidak berbau menyengat.\n10. Pupuk kompos siap digunakan untuk menyuburkan tanaman dan lahan pertanian.",
                'care_tips' => "Tools (Alat yang Dibutuhkan)\n• Ember atau tong komposter\n• Sekop kecil\n• Sarung tangan\n• Pisau atau gunting untuk mencacah daun\n• Sprayer atau alat penyiram\n• Terpal atau penutup komposter\n• Pengaduk kayu",
            ],
            [
                'user_id' => $adminId,
                'image' => 'https://youtu.be/wAhJvDH5b4k?si=jepz2cfmxSPNWXXm',
                'title' => 'Pupuk Organik Cair',
                'category' => 'Panduan Membuat Pupuk',
                'short_desc' => '',
                'long_desc' => 'Pupuk Organik Cair (POC) adalah pupuk yang dibuat dari bahan-bahan organik yang difermentasi sehingga menghasilkan larutan kaya unsur hara. Pupuk ini mudah diserap oleh tanaman karena diaplikasikan langsung pada daun atau tanah. Penggunaan POC dapat meningkatkan pertumbuhan tanaman, memperbaiki kesuburan tanah, meningkatkan hasil panen, serta mengurangi ketergantungan pada pupuk kimia. Pembuatan POC juga membantu memanfaatkan limbah organik rumah tangga menjadi produk yang bernilai guna.',
                'benefits' => "Ingredients (Bahan-bahan)\n• 2 kg sisa sayuran dan buah-buahan\n• 1 liter air cucian beras\n• 200 ml EM4\n• 250 gram gula merah\n• 5 liter air bersih\n• 500 gram daun hijau (opsional)",
                'planting_steps' => "Making Steps (Langkah Pembuatan)\n1. Potong kecil-kecil sisa sayuran, buah-buahan, dan daun hijau agar proses fermentasi lebih cepat.\n2. Larutkan gula merah ke dalam air bersih hingga tercampur merata.\n3. Masukkan bahan organik yang telah dicacah ke dalam ember atau jerigen.\n4. Tambahkan air cucian beras dan larutan gula merah ke dalam wadah.\n5. Tuangkan EM4 lalu aduk seluruh bahan hingga tercampur rata.\n6. Tutup rapat wadah, tetapi buka sebentar setiap 2–3 hari untuk mengeluarkan gas hasil fermentasi.\n7. Simpan wadah di tempat teduh selama 10–14 hari.\n8. Setelah fermentasi selesai, saring larutan untuk memisahkan ampas dan cairan pupuk.\n9. Masukkan pupuk cair ke dalam botol penyimpanan yang bersih.\n10. Sebelum digunakan, encerkan pupuk dengan perbandingan 1:10 (1 bagian pupuk dan 10 bagian air), lalu semprotkan ke tanaman atau siramkan ke media tanam.",
                'care_tips' => "Tools (Alat yang Dibutuhkan)\n• Ember atau jerigen bertutup\n• Pisau atau gunting\n• Pengaduk kayu\n• Corong\n• Saringan kain\n• Botol penyimpanan\n• Sarung tangan",
            ],
            [
                'user_id' => $adminId,
                'image' => 'https://youtu.be/70Mzo4LppLI?si=4pxT-MBN-hw3KwgO',
                'title' => 'Pupuk Organik dari Kotoran Kambing',
                'category' => 'Panduan Membuat Pupuk',
                'short_desc' => '',
                'long_desc' => 'Pupuk organik hasil olahan kotoran kambing merupakan pupuk alami yang dibuat melalui proses fermentasi atau pengomposan kotoran kambing sehingga aman dan kaya akan unsur hara bagi tanaman. Pupuk ini mengandung nitrogen (N), fosfor (P), dan kalium (K) yang membantu pertumbuhan akar, batang, daun, serta meningkatkan produktivitas tanaman. Selain ramah lingkungan, penggunaan pupuk organik dari kotoran kambing juga dapat memperbaiki struktur tanah, meningkatkan aktivitas mikroorganisme tanah, dan mengurangi ketergantungan pada pupuk kimia.',
                'benefits' => "Ingredients (Bahan-bahan)\n• 10 kg kotoran kambing kering\n• 2 kg sekam padi atau serbuk gergaji\n• 1 kg dedak halus\n• 200 ml EM4\n• 250 gram gula merah\n• 10 liter air bersih\n• 1 kg daun kering (opsional)",
                'planting_steps' => "Making Steps (Langkah Pembuatan)\n1. Siapkan kotoran kambing yang sudah cukup kering dan bebas dari sampah anorganik.\n2. Campurkan kotoran kambing dengan sekam padi, dedak halus, dan daun kering hingga merata.\n3. Larutkan gula merah ke dalam air, kemudian tambahkan EM4 dan aduk hingga tercampur sempurna.\n4. Siram larutan EM4 ke campuran bahan secara perlahan sambil diaduk hingga kelembapannya cukup (sekitar 30–40%).\n5. Tumpuk atau masukkan campuran ke dalam wadah fermentasi.\n6. Tutup menggunakan terpal agar proses fermentasi berjalan optimal.\n7. Lakukan pembalikan atau pengadukan setiap 3–4 hari sekali untuk menjaga sirkulasi udara dan mempercepat proses penguraian.\n8. Fermentasikan selama 2–4 minggu hingga warna pupuk menjadi lebih gelap, tidak berbau menyengat, dan teksturnya remah.\n9. Jemur pupuk yang telah matang hingga kadar air berkurang.\n10. Pupuk organik dari kotoran kambing siap digunakan pada tanaman dengan cara ditaburkan di sekitar area perakaran atau dicampurkan ke media tanam.",
                'care_tips' => "Tools (Alat yang Dibutuhkan)\n• Ember atau drum fermentasi\n• Sekop\n• Sarung tangan\n• Terpal atau plastik penutup\n• Pengaduk kayu\n• Timbangan\n• Sprayer atau alat penyiram",
            ],
        ];

        foreach ($modules as $module) {
            Module::updateOrCreate(
                ['title' => $module['title']],
                $module
            );
        }
    }
}
