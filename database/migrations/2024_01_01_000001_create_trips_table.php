<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vehicle_id');
            $table->unsignedBigInteger('driver_id');
            $table->date('date');
            
            // České/Slovenské typy pracovních cest
            $table->enum('purpose', [
                'pracovni_cesta',      // Pracovní cesta (Business trip)
                'smisena_cesta',       // Smíšená cesta (Mixed business/private)
                'soukroma_cesta',      // Soukromá cesta (Private trip)
                'dovolena',            // Dovolená (Vacation)
                'sluzebni_jizda',      // Služební jízda (Service trip)
                'osobni_business',     // Osobní business
                'ostatni'              // Ostatní (Other)
            ]);
            
            // GPS Počátek trasy
            $table->string('start_location', 255); // Adresa začátku
            $table->point('start_coordinates')->nullable(); // GPS souřadnice
            $table->string('start_city', 100);
            $table->string('start_country', 2)->default('CZ');
            
            // GPS Konec trasy
            $table->string('end_location', 255); // Adresa konce
            $table->point('end_coordinates')->nullable(); // GPS souřadnice
            $table->string('end_city', 100);
            $table->string('end_country', 2)->default('CZ');
            
            // Kilometražní údaje
            $table->integer('start_odometer');
            $table->integer('end_odometer');
            $table->integer('distance_km')->generatedAs('end_odometer - start_odometer');
            
            // Časové údaje
            $table->time('start_time');
            $table->time('end_time');
            $table->decimal('duration_hours', 4, 2)->nullable(); // Vypočítaně
            
            // Palivo
            $table->decimal('fuel_consumed_l', 6, 2)->nullable();
            $table->decimal('fuel_cost_czk', 8, 2)->nullable();
            
            // Popisy a účely
            $table->text('description');
            $table->string('client_name', 100)->nullable();
            $table->string('project_number', 50)->nullable();
            $table->string('invoice_number', 50)->nullable();
            
            // Verifikace (zcela nutné pro daňovou kontrolu)
            $table->boolean('is_verified')->default(false);
            $table->text('verification_notes')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->string('verified_by', 100)->nullable();
            
            // Dokumentace pro audit
            $table->string('odometer_photo_start')->nullable();
            $table->string('odometer_photo_end')->nullable();
            $table->json('gps_track')->nullable(); // Kompletní GPS trasa pro audit
            
            // Stav záznamu
            $table->enum('status', ['draft', 'pending', 'verified', 'rejected', 'completed'])->default('draft');
            
            // Kompatibilita s českými a slovenskými daňovými úřady
            $table->string('tax_authority_reference')->nullable(); // Číslo pro daňový úřad
            $table->date('tax_period_end')->nullable(); // Konec zdaňovacího období
            
            $table->softDeletes();
            $table->timestamps();
            
            // Foreign keys
            $table->foreign('vehicle_id')->references('id')->on('vehicles')->onDelete('cascade');
            $table->foreign('driver_id')->references('id')->on('drivers')->onDelete('cascade');
            
            // Indexy pro optimalizaci dotazů
            $table->index(['vehicle_id', 'date']);
            $table->index(['driver_id', 'date']);
            $table->index(['purpose', 'date']);
            $table->index(['tax_period_end', 'status']);
            
            // Indexy pro hledání v textech
            $table->fullText(['start_location', 'end_location', 'description']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trips');
    }
};