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
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            
            // Trip details
            $table->timestamp('start_at');
            $table->timestamp('end_at')->nullable();
            $table->decimal('start_odometer', 8, 1);
            $table->decimal('end_odometer', 8, 1)->nullable();
            $table->decimal('distance', 6, 1)->nullable(); // km
            
            // Locations
            $table->string('start_location');
            $table->string('start_address')->nullable();
            $table->string('start_city')->nullable();
            $table->string('start_postal_code')->nullable();
            
            $table->string('end_location');
            $table->string('end_address')->nullable();
            $table->string('end_city')->nullable();
            $table->string('end_postal_code')->nullable();
            
            // Business trip details for tax compliance
            $table->enum('purpose', [
                'business',      // Pracovní cesta
                'mixed',         // Smíšená cesta
                'private',       // Soukromá cesta
                'commute',       // Cesta do práce
                'client_meeting' // Setkání s klientem
            ]);
            $table->text('business_purpose')->nullable();
            $table->text('client_name')->nullable();
            $table->text('notes')->nullable();
            
            // Fuel tracking
            $table->decimal('fuel_start_level', 4, 1)->nullable(); // liters
            $table->decimal('fuel_end_level', 4, 1)->nullable();   // liters
            $table->decimal('fuel_consumed', 4, 1)->nullable();    // liters
            $table->decimal('fuel_consumption_actual', 4, 2)->nullable(); // l/100km
            
            // Status and compliance
            $table->enum('status', [
                'draft',      // Rozpracováno
                'completed',  // Dokončeno
                'verified',   // Zkontrolováno
                'archived'    // Archivováno
            ])->default('completed');
            
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes for reporting
            $table->index(['vehicle_id', 'start_at']);
            $table->index(['driver_id', 'start_at']);
            $table->index(['company_id', 'start_at']);
            $table->index(['purpose', 'start_at']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trips');
    }
};