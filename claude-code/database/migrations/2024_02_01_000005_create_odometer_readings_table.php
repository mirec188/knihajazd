<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('odometer_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('trip_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            
            $table->decimal('odometer_value', 8, 1); // km
            $table->date('reading_date');
            $table->time('reading_time')->nullable();
            $table->string('location')->nullable();
            
            // Type of reading
            $table->enum('reading_type', [
                'daily_check',   // Denní kontrola
                'trip_start',    // Začátek cesty
                'trip_end',      // Konec cesty
                'monthly_check', // Měsíční kontrola
                'maintenance',   // Kontrola při údržbě
                'refueling',     // Po tankování
                'other'          // Jiné
            ]);
            
            // Photo evidence
            $table->string('photo_path')->nullable();
            $table->string('photo_filename')->nullable();
            
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes
            $table->index(['vehicle_id', 'reading_date']);
            $table->index(['driver_id', 'reading_date']);
            $table->index(['company_id', 'reading_date']);
            $table->index(['reading_date', 'reading_type']);
            $table->index('odometer_value');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('odometer_readings');
    }
};