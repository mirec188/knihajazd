<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('email')->unique();
            $table->string('phone', 20)->nullable();
            
            // Adresa podle českého/slovenského formátu
            $table->string('street', 100);
            $table->string('house_number', 10);
            $table->string('city', 100);
            $table->string('postal_code', 5);
            $table->string('country', 2)->default('CZ'); // CZ nebo SK
            
            // Řidičský průkaz
            $table->string('drivers_license_number', 50)->unique();
            $table->string('drivers_license_category', 10);
            $table->date('drivers_license_expiry');
            
            // Daňová identifikace
            $table->string('ic', 20)->nullable(); // IČO pro české firmy
            $table->string('dic', 25)->nullable(); // DIČ pro české firmy
            $table->string('ic_dph', 25)->nullable(); // IČ DPH pro slovenské
            
            // Pracovní informace
            $table->boolean('is_active')->default(true);
            $table->date('employment_start')->default(DB::raw('CURRENT_DATE'));
            $table->date('employment_end')->nullable();
            
            // Kompenzace a benefity
            $table->decimal('mileage_rate', 6, 2)->default(0);
            $table->boolean('uses_personal_vehicle')->default(false);
            
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['first_name', 'last_name']);
            $table->index(['drivers_license_number']);
            $table->index(['is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drivers');
    }
};