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
            $table->string('brand');
            $table->string('model');
            $table->string('licence_plate')->unique(); // SPZ pro Česko/Slovensko
            $table->string('vin')->unique();
            $table->integer('year');
            $table->decimal('co2_emissions', 6, 2)->nullable(); // g/km pro EU emisní limity
            $table->string('eu_emission_class')->nullable(); // EU3, EU4, EU5, EU6
            $table->string('fuel_type'); // benzin, nafta, LPG, elektro, hybrid
            $table->decimal('fuel_consumption_urban', 4, 1)->nullable();
            $table->decimal('fuel_consumption_highway', 4, 1)->nullable();
            $table->decimal('fuel_consumption_combined', 4, 1)->nullable();
            
            // Česká a slovenská specifika
            $table->string('environmental_sticker')->nullable(); // Práporky pro ČR
            $table->string('technical_inspection_number')->nullable(); // TP číslo
            $table->date('technical_validity')->nullable();
            $table->date('insurance_validity')->nullable();
            $table->string('insurance_company')->nullable();
            $table->string('insurance_policy')->nullable();
            
            // Leasing/Důchodové informace
            $table->boolean('is_leased')->default(false);
            $table->string('leasing_company')->nullable();
            $table->date('leasing_end')->nullable();
            
            // Aktivní/Vozidlo mimo provoz
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};