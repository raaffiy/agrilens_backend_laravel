<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_diagnoses', function (Blueprint $table) {
            if (! Schema::hasColumn('ai_diagnoses', 'summary')) {
                $table->text('summary')->nullable()->after('nutrient_deficiency');
            }
            if (! Schema::hasColumn('ai_diagnoses', 'result_details')) {
                $table->json('result_details')->nullable()->after('recommendations');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ai_diagnoses', function (Blueprint $table) {
            $cols = array_filter([
                Schema::hasColumn('ai_diagnoses', 'summary') ? 'summary' : null,
                Schema::hasColumn('ai_diagnoses', 'result_details') ? 'result_details' : null,
            ]);
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};

