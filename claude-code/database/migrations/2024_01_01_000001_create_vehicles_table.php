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
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->string('license_plate')->unique();
            $table->string('vin')->nullable()->unique();
            $table->string('make');
            $table->string('model');
            $table->integer('year');
            $table->string('color')->nullable();
            $table->string('fuel_type'); // benzín, diesel, LPG, CNG, elektrina, hybrid
            $table->string('vehicle_type'); // osobné, nákladné, dodávka, SUV, motorka, autobus
            $table->integer('seats')->default(5);
            $table->integer('doors')->default(4);
            $table->string('engine_displacement')->nullable(); // napr. 1.5L, 2.0L
            $table->integer('engine_power_kw')->nullable(); // Výkon v kW
            $table->integer('co2_emissions')->nullable(); // CO2 v g/km
            $table->string('registration_number')->unique(); // ŠPZ
            $table->date('registration_expires');
            $table->string('insurance_company')->nullable();
            $table->string('insurance_policy')->nullable();
            $table->date('insurance_expires');
            $table->decimal('insurance_price', 10, 2)->nullable();
            $table->string('toll_category')->nullable(); // Kategória pre výbery
            $table->boolean('owned_by_company')->default(true);
            $table->boolean('is_active')->default(true);
            $table->decimal('odometer_start', 10, 2)->default(0);
            $table->text('notes')->nullable();
            $table->json('specifications')->nullable();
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