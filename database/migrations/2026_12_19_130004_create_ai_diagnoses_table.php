<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_diagnoses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('plant_id')->nullable()->constrained('greenhouse_plants')->nullOnDelete()->cascadeOnUpdate();
            $table->enum('mode', ['plant_vision', 'soil_manual'])->index();
            $table->string('image_path')->nullable();
            $table->json('input_payload')->nullable();
            $table->string('identified_plant')->nullable();
            $table->string('leaf_condition')->nullable();
            $table->text('disease_indication')->nullable();
            $table->text('nutrient_deficiency')->nullable();
            $table->json('recommendations')->nullable();
            $table->text('raw_response')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_diagnoses');
    }
};

