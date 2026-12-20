<?php

namespace Database\Seeders;

use App\Models\CareLog;
use App\Models\CareRecommendation;
use App\Models\CareSchedule;
use App\Models\EnvironmentLog;
use App\Models\Greenhouse;
use App\Models\GreenhousePlant;
use App\Models\HarvestRecord;
use App\Models\Order;
use App\Models\PlantGrowthLog;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Database\Seeder;

class GreenhouseMarketplaceSeeder extends Seeder
{
    public function run(): void
    {
        $seller = User::where('email', 'seller@agrilens.test')->first();
        $buyer = User::where('email', 'buyer@agrilens.test')->first();
        if (! $seller || ! $buyer) {
            return;
        }

        $greenhouse = Greenhouse::updateOrCreate(
            ['user_id' => $seller->id, 'name' => 'Greenhouse Utama Blok A'],
            [
                'location' => 'Lahan Riset AgriLens, Sektor Utara',
                'area_m2' => 120.5,
                'description' => 'Greenhouse budidaya hortikultura organik dan tanaman hidroponik siap panen.',
                'target_temp_min' => 21,
                'target_temp_max' => 31,
                'target_humidity_min' => 60,
                'target_humidity_max' => 82,
                'target_ph_min' => 5.8,
                'target_ph_max' => 6.8,
                'status' => 'active',
            ]
        );

        $cabai = GreenhousePlant::updateOrCreate(
            ['greenhouse_id' => $greenhouse->id, 'name' => 'Cabai Rawit Merah'],
            [
                'variety' => 'F1 Ori 212',
                'planted_at' => now()->subDays(45)->toDateString(),
                'estimated_harvest_at' => now()->addDays(15)->toDateString(),
                'quantity' => 60,
                'status' => 'growing',
                'photo' => '/uploads/modules/img_1780051235867_sdlq2vl27x9.png',
                'notes' => 'Pertumbuhan vegetatif kuat, mulai muncul bunga.',
            ]
        );

        $selada = GreenhousePlant::updateOrCreate(
            ['greenhouse_id' => $greenhouse->id, 'name' => 'Selada Romaine Organik'],
            [
                'variety' => 'Green Romaine',
                'planted_at' => now()->subDays(32)->toDateString(),
                'estimated_harvest_at' => now()->addDays(3)->toDateString(),
                'quantity' => 80,
                'status' => 'ready_harvest',
                'notes' => 'Siap dipanen dan dipasarkan melalui titik temu COD kawasan Telkom University.',
            ]
        );

        if (PlantGrowthLog::where('plant_id', $cabai->id)->count() === 0) {
            PlantGrowthLog::create([
                'plant_id' => $cabai->id,
                'user_id' => $seller->id,
                'recorded_at' => now()->subDays(7),
                'height_cm' => 34.5,
                'leaf_count' => 18,
                'condition' => 'sehat',
                'notes' => 'Daun hijau merata, bebas kutu daun.',
            ]);
            PlantGrowthLog::create([
                'plant_id' => $cabai->id,
                'user_id' => $seller->id,
                'recorded_at' => now()->subDay(),
                'height_cm' => 41.2,
                'leaf_count' => 24,
                'condition' => 'sehat',
                'notes' => 'Mulai pembentukan bakal buah.',
            ]);
        }

        if (EnvironmentLog::where('greenhouse_id', $greenhouse->id)->count() === 0) {
            EnvironmentLog::create([
                'greenhouse_id' => $greenhouse->id,
                'user_id' => $seller->id,
                'source' => 'manual',
                'temperature_c' => 28.4,
                'air_humidity_pct' => 72.0,
                'soil_moisture_pct' => 61.5,
                'soil_ph' => 6.3,
                'light_lux' => 18500,
                'recorded_at' => now()->subHours(6),
            ]);
            EnvironmentLog::create([
                'greenhouse_id' => $greenhouse->id,
                'user_id' => $seller->id,
                'source' => 'manual',
                'temperature_c' => 29.1,
                'air_humidity_pct' => 69.5,
                'soil_moisture_pct' => 58.0,
                'soil_ph' => 6.4,
                'light_lux' => 20400,
                'recorded_at' => now()->subHour(),
            ]);
        }

        if (CareSchedule::where('plant_id', $cabai->id)->count() === 0) {
            $watering = CareSchedule::create([
                'plant_id' => $cabai->id,
                'care_type' => 'watering',
                'title' => 'Penyiraman Pagi Rutin',
                'frequency_days' => 1,
                'next_due_date' => now()->toDateString(),
                'dosage_notes' => '250 ml per polybag pada pagi hari.',
                'is_active' => true,
            ]);

            CareSchedule::create([
                'plant_id' => $cabai->id,
                'care_type' => 'fertilizing',
                'title' => 'Pemupukan Organik Cair (POC)',
                'frequency_days' => 7,
                'next_due_date' => now()->addDays(2)->toDateString(),
                'dosage_notes' => 'Encerkan 1:10 dengan air bersih.',
                'is_active' => true,
            ]);

            CareLog::create([
                'plant_id' => $cabai->id,
                'care_schedule_id' => $watering->id,
                'user_id' => $seller->id,
                'care_type' => 'watering',
                'performed_at' => now()->subDay(),
                'notes' => 'Penyiraman selesai merata.',
            ]);
        }

        if (CareRecommendation::where('greenhouse_id', $greenhouse->id)->count() === 0) {
            CareRecommendation::create([
                'greenhouse_id' => $greenhouse->id,
                'plant_id' => $cabai->id,
                'source' => 'rule_engine',
                'severity' => 'info',
                'title' => 'Persiapan Fase Pembuahan Cabai',
                'recommendation_text' => 'Tanaman memasuki minggu ke-6. Tambahkan kalium organik secara bertahap dan jaga sirkulasi udara tetap stabil.',
                'is_resolved' => false,
            ]);
        }

        if (HarvestRecord::where('plant_id', $selada->id)->count() === 0) {
            HarvestRecord::create([
                'plant_id' => $selada->id,
                'user_id' => $seller->id,
                'scheduled_date' => now()->addDays(3)->toDateString(),
                'quantity' => 25,
                'unit' => 'kg',
                'quality_grade' => 'A',
                'status' => 'scheduled',
                'notes' => 'Panen perdana selada organik kualitas super.',
            ]);
        }

        $profile = SellerProfile::updateOrCreate(
            ['user_id' => $seller->id],
            [
                'store_name' => 'Kebun Hijau Nusantara',
                'slug' => 'kebun-hijau-nusantara-' . $seller->id,
                'bio' => 'Menyediakan bibit & tanaman produktif sehat langsung dari greenhouse terpantau.',
                'phone' => '081298765432',
                'address' => 'Kawasan Telkom University, Terusan Buah Batu, Bandung',
                'supported_gates' => Order::GATES,
                'verification_status' => 'approved',
                'rejection_reason' => null,
                'verified_at' => now(),
            ]
        );

        $product1 = Product::updateOrCreate(
            ['seller_id' => $profile->id, 'name' => 'Bibit Cabai Rawit F1 Ori 212'],
            [
                'greenhouse_plant_id' => $cabai->id,
                'category' => 'Bibit Sayuran',
                'description' => 'Bibit cabai rawit sehat siap tanam dalam polybag, dirawat di greenhouse bebas pestisida kimia berat.',
                'price' => 15000,
                'stock' => 40,
                'unit' => 'polybag',
                'image' => '/uploads/modules/img_1780051235867_sdlq2vl27x9.png',
                'is_active' => true,
            ]
        );

        $product2 = Product::updateOrCreate(
            ['seller_id' => $profile->id, 'name' => 'Selada Romaine Organik Segar'],
            [
                'greenhouse_plant_id' => $selada->id,
                'category' => 'Sayuran Segar',
                'description' => 'Selada Romaine renyah hasil panen greenhouse terkontrol. Cocok untuk salad dan konsumsi harian.',
                'price' => 22000,
                'stock' => 30,
                'unit' => 'pack',
                'image' => '/uploads/modules/img_1780051905652_3wlnjb6rrb2.png',
                'is_active' => true,
            ]
        );

        if (Order::count() === 0) {
            $order = Order::create([
                'order_code' => 'AGL-DEMO-0001',
                'buyer_id' => $buyer->id,
                'seller_id' => $profile->id,
                'gate_code' => 'gate_1',
                'meetup_note' => 'Besok pukul 10:00 WIB',
                'pickup_code' => 'G1-9421',
                'payment_method' => 'cod',
                'payment_status' => 'unpaid',
                'buyer_phone' => '081355551234',
                'total_amount' => 37000,
                'status' => 'ready_at_gate',
                'notes' => 'Mohon pilih bibit yang batangnya kokoh.',
            ]);

            $order->items()->createMany([
                [
                    'product_id' => $product1->id,
                    'product_name' => $product1->name,
                    'price' => $product1->price,
                    'quantity' => 1,
                    'subtotal' => 15000,
                ],
                [
                    'product_id' => $product2->id,
                    'product_name' => $product2->name,
                    'price' => $product2->price,
                    'quantity' => 1,
                    'subtotal' => 22000,
                ],
            ]);
        }
    }
}

