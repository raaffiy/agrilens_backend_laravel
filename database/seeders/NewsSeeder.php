<?php

namespace Database\Seeders;

use App\Models\News;
use App\Models\User;
use Illuminate\Database\Seeder;

class NewsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminId = User::where('email', 'mraafi122@gmail.com')->value('id');

        $newsList = [
            [
                'user_id' => $adminId,
                'image' => '/uploads/news/img_1780115526128_40r2poumqxk.jpg',
                'title' => 'Teknologi AI dan Drone Tingkatkan Produktivitas Pertanian Indonesia',
                'category' => 'Teknologi',
                'post_date' => '2026-05-30',
                'long_desc' => "Perkembangan teknologi kecerdasan buatan (Artificial Intelligence/AI) dan drone semakin memberikan dampak positif bagi sektor pertanian Indonesia. Berbagai perusahaan agritech dan institusi penelitian mulai mengembangkan solusi digital yang mampu membantu petani dalam memantau kondisi lahan secara real-time, mendeteksi serangan hama lebih cepat, serta mengoptimalkan penggunaan pupuk dan air.\n\nPenggunaan drone pertanian memungkinkan pemetaan lahan yang lebih akurat melalui citra udara beresolusi tinggi. Data yang diperoleh kemudian dianalisis menggunakan teknologi AI untuk mengidentifikasi tingkat kesehatan tanaman, kebutuhan nutrisi, dan potensi risiko gagal panen. Dengan pendekatan ini, petani dapat mengambil keputusan yang lebih tepat dan efisien.\n\nSelain itu, teknologi Internet of Things (IoT) juga mulai diterapkan melalui sensor tanah yang mampu mengukur kelembapan, suhu, dan kandungan unsur hara. Informasi tersebut dapat diakses langsung melalui aplikasi mobile sehingga petani dapat memantau kondisi lahan kapan saja dan di mana saja.\n\nPara ahli menilai bahwa integrasi AI, drone, dan IoT berpotensi meningkatkan produktivitas pertanian hingga puluhan persen, sekaligus mengurangi biaya operasional. Teknologi ini diharapkan dapat menjadi solusi untuk menghadapi tantangan pertanian modern seperti perubahan iklim, keterbatasan lahan, dan meningkatnya kebutuhan pangan nasional.\n\nPemerintah dan berbagai pihak terkait terus mendorong adopsi teknologi digital di sektor agrikultur guna menciptakan sistem pertanian yang lebih cerdas, berkelanjutan, dan mampu meningkatkan kesejahteraan petani Indonesia.",
            ],
            [
                'user_id' => $adminId,
                'image' => '/uploads/news/img_1780115782713_mdfwbo7ie8m.jpg',
                'title' => 'Harga Cabai Merah Naik 15% Akibat Cuaca Ekstrem di Sejumlah Daerah',
                'category' => 'Harga Pasar',
                'post_date' => '2026-05-30',
                'long_desc' => "Harga cabai merah di berbagai pasar tradisional mengalami kenaikan hingga 15% dalam dua pekan terakhir. Kenaikan harga ini dipicu oleh curah hujan tinggi yang menyebabkan penurunan hasil panen di sejumlah sentra produksi cabai di Indonesia.\n\nBerdasarkan laporan pedagang dan petani, pasokan cabai dari daerah penghasil utama mengalami penurunan akibat meningkatnya serangan penyakit tanaman serta terganggunya proses distribusi. Kondisi tersebut menyebabkan stok di pasar menjadi lebih terbatas dibandingkan permintaan masyarakat yang tetap tinggi.\n\nSaat ini harga cabai merah di beberapa wilayah berkisar antara Rp55.000 hingga Rp75.000 per kilogram, tergantung kualitas dan lokasi penjualan. Para petani berharap kondisi cuaca membaik dalam beberapa minggu ke depan agar produksi dapat kembali normal dan harga menjadi lebih stabil.\n\nPemerintah daerah bersama dinas pertanian terus melakukan pemantauan terhadap perkembangan harga komoditas hortikultura serta memberikan pendampingan kepada petani untuk mengurangi dampak perubahan cuaca terhadap hasil panen. Langkah ini diharapkan dapat menjaga kestabilan pasokan dan harga cabai di pasar.\n\nAnalis agribisnis memprediksi harga cabai akan mulai stabil ketika musim panen berikutnya tiba dan distribusi antarwilayah kembali berjalan lancar. Masyarakat diimbau untuk berbelanja secara bijak dan tidak melakukan pembelian berlebihan yang dapat memicu lonjakan harga lebih lanjut.",
            ],
            [
                'user_id' => $adminId,
                'image' => '/uploads/news/img_1780116218336_lqeo34fvfq.jpg',
                'title' => 'Memasuki Musim Kemarau Basah, Petani Diimbau Atur Strategi Pola Tanam',
                'category' => 'Cuaca & Iklim',
                'post_date' => '2026-05-30',
                'long_desc' => "Fenomena kemarau basah yang diprediksi akan melanda sebagian besar wilayah sentra pangan di Indonesia menuntut para pelaku sektor agrikultur untuk lebih sigap dalam melakukan adaptasi lapangan. Kemarau basah, yang ditandai dengan intensitas hujan yang tetap tinggi meskipun telah memasuki periode musim kering, membawa tantangan ganda: risiko serangan hama penyakit yang menyukai kelembapan tinggi serta potensi kerusakan fisik pada tanaman akibat curah hujan ekstrem yang tidak terduga.\n\nGuna mengantisipasi risiko gagal panen, pemerintah melalui dinas terkait mengimbau para petani untuk segera merombak strategi dan pola tanam tradisional. Langkah mitigasi yang direkomendasikan meliputi peralihan ke varietas benih yang lebih tahan terhadap genangan air, perbaikan sistem drainase lahan agar tidak terjadi pembusukan akar, serta diversifikasi komoditas yang adaptif. Pengaturan manajemen air yang ketat menjadi kunci utama agar tanaman tetap mendapatkan nutrisi optimal tanpa terganggu oleh anomali iklim yang terjadi.",
            ],
        ];

        foreach ($newsList as $item) {
            News::updateOrCreate(
                ['title' => $item['title']],
                $item
            );
        }
    }
}
