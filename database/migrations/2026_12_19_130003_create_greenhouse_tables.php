<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('greenhouses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('name');
            $table->string('location');
            $table->decimal('area_m2', 8, 2)->nullable();
            $table->text('description')->nullable();
            $table->decimal('target_temp_min', 5, 2)->default(20.00);
            $table->decimal('target_temp_max', 5, 2)->default(32.00);
            $table->decimal('target_humidity_min', 5, 2)->default(55.00);
            $table->decimal('target_humidity_max', 5, 2)->default(85.00);
            $table->decimal('target_ph_min', 4, 2)->default(5.50);
            $table->decimal('target_ph_max', 4, 2)->default(7.00);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
        });

        Schema::create('greenhouse_plants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('greenhouse_id')->constrained('greenhouses')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('name');
            $table->string('variety')->nullable();
            $table->date('planted_at');
            $table->date('estimated_harvest_at')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->enum('status', ['growing', 'ready_harvest', 'harvested', 'failed'])->default('growing')->index();
            $table->string('photo')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('plant_growth_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plant_id')->constrained('greenhouse_plants')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->dateTime('recorded_at');
            $table->decimal('height_cm', 7, 2)->nullable();
            $table->unsignedInteger('leaf_count')->nullable();
            $table->enum('condition', ['sehat', 'perlu_perhatian', 'sakit'])->default('sehat');
            $table->string('photo')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('environment_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('greenhouse_id')->constrained('greenhouses')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->string('device_code', 100)->nullable()->index();
            $table->enum('source', ['manual', 'iot_sensor'])->default('manual')->index();
            $table->decimal('temperature_c', 5, 2);
            $table->decimal('air_humidity_pct', 5, 2);
            $table->decimal('soil_moisture_pct', 5, 2);
            $table->decimal('soil_ph', 4, 2);
            $table->decimal('light_lux', 10, 2)->nullable();
            $table->json('raw_payload')->nullable();
            $table->dateTime('recorded_at')->index();
            $table->timestamps();
        });

        Schema::create('care_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plant_id')->constrained('greenhouse_plants')->cascadeOnDelete()->cascadeOnUpdate();
            $table->enum('care_type', ['watering', 'fertilizing', 'pest_control', 'pruning']);
            $table->string('title');
            $table->unsignedInteger('frequency_days')->default(1);
            $table->date('next_due_date')->index();
            $table->text('dosage_notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('care_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plant_id')->constrained('greenhouse_plants')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('care_schedule_id')->nullable()->constrained('care_schedules')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->enum('care_type', ['watering', 'fertilizing', 'pest_control', 'pruning']);
            $table->dateTime('performed_at');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('care_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('greenhouse_id')->constrained('greenhouses')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('plant_id')->nullable()->constrained('greenhouse_plants')->cascadeOnDelete()->cascadeOnUpdate();
            $table->enum('source', ['rule_engine', 'ai_camera'])->default('rule_engine');
            $table->enum('severity', ['info', 'warning', 'critical'])->default('info');
            $table->string('title');
            $table->text('recommendation_text');
            $table->boolean('is_resolved')->default(false)->index();
            $table->dateTime('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('harvest_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plant_id')->constrained('greenhouse_plants')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->date('scheduled_date');
            $table->date('harvested_at')->nullable();
            $table->decimal('quantity', 10, 2)->default(0);
            $table->string('unit', 30)->default('kg');
            $table->enum('quality_grade', ['A', 'B', 'C'])->default('A');
            $table->enum('status', ['scheduled', 'completed', 'cancelled'])->default('scheduled')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('harvest_records');
        Schema::dropIfExists('care_recommendations');
        Schema::dropIfExists('care_logs');
        Schema::dropIfExists('care_schedules');
        Schema::dropIfExists('environment_logs');
        Schema::dropIfExists('plant_growth_logs');
        Schema::dropIfExists('greenhouse_plants');
        Schema::dropIfExists('greenhouses');
    }
};

