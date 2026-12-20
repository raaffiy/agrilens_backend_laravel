<?php

use App\Models\Order;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'gate_code')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('gate_code', 64)->change();
            });

            DB::table('orders')
                ->where('gate_code', 'gate_4')
                ->update(['gate_code' => 'indomaret_podomoro']);
        }

        if (Schema::hasTable('seller_profiles') && Schema::hasColumn('seller_profiles', 'supported_gates')) {
            $newGatesJson = json_encode(Order::GATES);

            DB::table('seller_profiles')->select(['id', 'supported_gates'])->orderBy('id')->each(function ($row) use ($newGatesJson) {
                $gates = json_decode((string) $row->supported_gates, true);
                if (! is_array($gates) || in_array('gate_4', $gates, true)) {
                    DB::table('seller_profiles')
                        ->where('id', $row->id)
                        ->update(['supported_gates' => $newGatesJson]);
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'gate_code')) {
            DB::table('orders')
                ->whereIn('gate_code', ['indomaret_podomoro', 'alfamidi_podomoro'])
                ->update(['gate_code' => 'gate_1']);
        }
    }
};

