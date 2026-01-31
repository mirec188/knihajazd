<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('license_plate')->unique();
            $table->string('vin')->nullable()->unique();
            $table->string('make');
            $table->string('model');
            $table->year('year');
            $table->string('fuel_type');
            $table->decimal('fuel_consumption_city', 5, 2)->nullable();
            $table->decimal('fuel_consumption_highway', 5, 2)->nullable();
            $table->decimal('fuel_consumption_combined', 5, 2)->nullable();
            $table->integer('engine_capacity')->nullable(); // cm3
            $table->integer('engine_power')->nullable(); // kW
            $table->string('transmission')->nullable();
            $table->string('color')->nullable();
            $table->decimal('kerb_weight', 6, 2)->nullable(); // kg
            $table->string('category'); // personal, commercial, truck, etc.
            
            // Czech/Slovak compliance fields
            $table->string('tp_stk_number')->nullable(); // Technical certificate number
            $table->date('tp_stk_expires_at')->nullable();
            $table->string('emission_class')->nullable(); // EURO 1-6, EEV
            $table->string('environmental_sticker')->nullable(); // Czech environmental sticker
            $table->boolean('is_leasing')->default(false);
            $table->string('leasing_company')->nullable();
            $table->string('insurance_company')->nullable();
            $table->string('insurance_policy_number')->nullable();
            $table->date('insurance_expires_at')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['company_id', 'license_plate']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};