<?php

use Illuminate\Support\Facades\Route;
use App\Http\Livewire\Trip\TripForm;
use App\Http\Livewire\Trip\TripList;
use App\Http\Livewire\Expense\ExpenseForm;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\InvoiceController;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth', 'verified'])->group(function () {
    
    // Dashboard
    Route::view('/dashboard', 'dashboard')->name('dashboard');
    
    // Vehicle Management
    Route::resource('vehicles', \App\Http\Controllers\VehicleController::class);
    
    // Driver Management
    Route::resource('drivers', \App\Http\Controllers\DriverController::class);
    
    // Trip Management
    Route::prefix('trips')->group(function () {
        Route::get('/', TripList::class)->name('trips.index');
        Route::get('/create', TripForm::class)->name('trips.create');
        Route::get('/{trip}/edit', TripForm::class)->name('trips.edit');
        Route::post('/{trip}/end', [\App\Http\Controllers\TripController::class, 'endTrip'])->name('trips.end');
    });
    
    // Expense Management
    Route::prefix('expenses')->group(function () {
        Route::get('/', [\App\Http\Controllers\ExpenseController::class, 'index'])->name('expenses.index');
        Route::get('/create', ExpenseForm::class)->name('expenses.create');
        Route::get('/{expense}/edit', ExpenseForm::class)->name('expenses.edit');
    });
    
    // Reports
    Route::prefix('reports')->group(function () {
        Route::get('/czech-tax', [ReportController::class, 'czechTax'])->name('reports.czech-tax');
        Route::get('/slovak-tax', [ReportController::class, 'slovakTax'])->name('reports.slovak-tax');
        Route::get('/export/{type}', [ReportController::class, 'exportTaxReport'])->name('reports.export');
        Route::get('/export/fuel', [ReportController::class, 'exportFuelReport'])->name('reports.export-fuel');
        Route::get('/export/vehicle/{vehicle}', [ReportController::class, 'exportVehicleReport'])->name('reports.export-vehicle');
    });
    
    // Invoices
    Route::prefix('invoices')->group(function () {
        Route::get('/', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::post('/generate', [InvoiceController::class, 'generate'])->name('invoices.generate');
        Route::post('/download/{invoice}', [InvoiceController::class, 'download'])->name('invoices.download');
    });
    
    // Settings
    Route::view('/settings', 'settings')->name('settings');
    
    // API Routes
    Route::prefix('api')->group(function () {
        Route::get('/vehicles', [\App\Http\Controllers\Api\VehicleController::class, 'index']);
        Route::get('/drivers', [\App\Http\Controllers\Api\DriverController::class, 'index']);
        Route::get('/trips', [\App\Http\Controllers\Api\TripController::class, 'index']);
    });
});