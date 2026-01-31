<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fuel_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('expense_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            
            // Receipt details
            $table->date('receipt_date');
            $table->time('receipt_time')->nullable();
            $table->string('receipt_number');
            $table->decimal('total_amount', 10, 2);
            $table->decimal('fuel_quantity', 6, 2); // liters
            $table->string('fuel_type');
            $table->decimal('price_per_liter', 6, 3);
            
            // Gas station details
            $table->string('gas_station_name');
            $table->string('gas_station_address');
            $table->string('gas_station_city');
            $table->string('gas_station_country');
            $table->string('gas_station_brand'); // Shell, OMV, etc.
            $table->string('gas_station_coordinates')->nullable(); // GPS lat,lng
            
            // Tax compliance
            $table->string('vat_rate', 5)->nullable(); // 21%, 15%, etc.
            $table->decimal('vat_amount', 10, 2)->nullable();
            $table->decimal('net_amount', 10, 2)->nullable();
            
            // Supplier details
            $table->string('supplier_name');
            $table->string('supplier_ico')->nullable(); // Company registration number
            $table->string('supplier_dic')->nullable(); // VAT ID
            
            // Document management
            $table->string('receipt_filename')->nullable(); // Original filename
            $table->string('receipt_path')->nullable(); // Storage path
            $table->string('receipt_mime_type')->nullable();
            $table->integer('receipt_file_size')->nullable();
            
            // Verification
            $table->boolean('is_digitized')->default(false); // OCR processed
            $table->boolean('is_verified')->default(false);
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes
            $table->index(['vehicle_id', 'receipt_date']);
            $table->index(['driver_id', 'receipt_date']);
            $table->index(['company_id', 'receipt_date']);
            $table->index('receipt_date');
            $table->index('fuel_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_receipts');
    }
};