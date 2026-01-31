<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('trip_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            
            // Expense details
            $table->enum('type', [
                'fuel',          // Palivo
                'fuel_advance',  // Záloha na palivo
                'maintenance',   // Údržba
                'repair',        // Oprava
                'toll',          // Mýto
                'parking',       // Parkování
                'highway',       // Dálniční známka
                'insurance',     // Pojištění
                'tax',          // Silniční daň
                'other'         // Ostatní
            ]);
            
            $table->decimal('amount', 10, 2);
            $table->date('expense_date');
            $table->string('currency', 3)->default('CZK');
            
            // Location and supplier
            $table->string('gas_station')->nullable();
            $table->string('supplier_name')->nullable();
            $table->string('supplier_address')->nullable();
            $table->string('supplier_city')->nullable();
            $table->string('supplier_postal_code')->nullable();
            $table->string('supplier_country')->nullable();
            
            // Czech/Slovak tax compliance fields
            $table->string('receipt_number')->nullable();
            $table->string('dic')->nullable(); // Supplier VAT ID
            $table->string('ico')->nullable(); // Supplier company ID
            
            // Fuel specific fields
            $table->decimal('fuel_quantity', 6, 2)->nullable(); // liters
            $table->string('fuel_type')->nullable();
            $table->decimal('fuel_price_per_liter', 6, 2)->nullable();
            
            // Receipt and verification
            $table->string('receipt_path')->nullable(); // Uploaded file path
            $table->boolean('is_verified')->default(false);
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            
            $table->text('description')->nullable();
            $table->text('notes')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes for reporting
            $table->index(['vehicle_id', 'expense_date']);
            $table->index(['company_id', 'expense_date']);
            $table->index(['driver_id', 'expense_date']);
            $table->index(['type', 'expense_date']);
            $table->index('expense_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};