<?php

namespace App\Services;

use App\Models\Trip;
use App\Models\Expense;
use App\Models\Vehicle;
use App\Models\Driver;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class BusinessTripInvoiceService
{
    protected $company;
    protected $client;
    protected $periodStart;
    protected $periodEnd;

    public function __construct($company = null, $client = null, $periodStart = null, $periodEnd = null)
    {
        $this->company = $company ?? Auth::user()->company;
        $this->periodStart = $periodStart ?? now()->startOfMonth();
        $this->periodEnd = $periodEnd ?? now()->endOfMonth();
    }

    public function generateForDriver(Driver $driver, $vehicle, $clientName, $periodStart = null, $periodEnd = null)
    {
        $periodStart = $periodStart ?? $this->periodStart;
        $periodEnd = $periodEnd ?? $this->periodEnd;

        $trips = Trip::where('driver_id', $driver->id)
            ->where('vehicle_id', $vehicle->id)
            ->whereBetween('start_at', [$periodStart, $periodEnd])
            ->where('purpose', 'business')
            ->with(['vehicle', 'driver'])
            ->orderBy('start_at')
            ->get();

        $expenses = Expense::where('driver_id', $driver->id)
            ->where('vehicle_id', $vehicle->id)
            ->whereBetween('expense_date', [$periodStart, $periodEnd])
            ->where('type', 'fuel')
            ->get();

        $totalDistance = $trips->sum(function ($trip) {
            return $trip->end_odometer ? ($trip->end_odometer - $trip->start_odometer) : 0;
        });

        $totalFuelCost = $expenses->sum('amount');
        
        // VAT rates (adjust based on your country)
        $vatRate = 0.21; // 21% for Czech Republic
        $vatAmount = $totalFuelCost * $vatRate;

        $data = [
            'company' => $this->company,
            'client' => $clientName,
            'driver' => $driver,
            'vehicle' => $vehicle,
            'trips' => $trips,
            'expenses' => $expenses,
            'period' => [
                'start' => $periodStart,
                'end' => $periodEnd,
            ],
            'totals' => [
                'distance' => $totalDistance,
                'fuel_cost' => $totalFuelCost,
                'vat' => $vatAmount,
                'total' => $totalFuelCost + $vatAmount,
            ],
            'currency' => 'CZK',
        ];

        return PDF::loadView('invoices.business-trip', $data)
            ->setPaper('A4', 'portrait')
            ->setOptions([
                'defaultFont' => 'DejaVu Sans',
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
            ]);
    }

    public function generateForPeriod($clientName, $periodStart = null, $periodEnd = null)
    {
        $periodStart = $periodStart ?? $this->periodStart;
        $periodEnd = $periodEnd ?? $this->periodEnd;

        $trips = Trip::where('company_id', $this->company->id)
            ->whereBetween('start_at', [$periodStart, $periodEnd])
            ->where('purpose', 'business')
            ->with(['vehicle', 'driver'])
            ->orderBy('start_at')
            ->get();

        $expenses = Expense::where('company_id', $this->company->id)
            ->whereBetween('expense_date', [$periodStart, $periodEnd])
            ->where('type', 'fuel')
            ->get();

        $driversReport = $trips->groupBy('driver_id')->map(function ($driverTrips) {
            return [
                'driver' => $driverTrips->first()->driver,
                'trips' => $driverTrips,
                'total_distance' => $driverTrips->sum(function ($trip) {
                    return $trip->end_odometer ? ($trip->end_odometer - $trip->start_odometer) : 0;
                }),
            ];
        });

        $totalDistance = $trips->sum(function ($trip) {
            return $trip->end_odometer ? ($trip->end_odometer - $trip->start_odometer) : 0;
        });

        $totalFuelCost = $expenses->sum('amount');
        
        // Calculate based on standard rates when appropriate
        $standardRate = 5.50; // CZK per km for passenger vehicles
        $fuelReimbursement = min($totalFuelCost, $totalDistance * $standardRate);
        
        $vatRate = 0.21;
        $vatAmount = $totalFuelCost * $vatRate;

        $data = [
            'company' => $this->company,
            'client' => $clientName,
            'trips' => $trips,
            'driversReport' => $driversReport,
            'expenses' => $expenses,
            'period' => [
                'start' => Carbon::parse($periodStart),
                'end' => Carbon::parse($periodEnd),
            ],
            'totals' => [
                'distance' => $totalDistance,
                'fuel_cost' => $totalFuelCost,
                'reimbursement' => $fuelReimbursement,
                'vat' => $vatAmount,
                'total' => $fuelReimbursement + $vatAmount,
            ],
            'rates' => [
                'standard' => $standardRate,
                'vat' => $vatRate * 100 . '%',
            ],
            'currency' => 'CZK',
        ];

        return PDF::loadView('invoices.period-summary', $data)
            ->setPaper('A4', 'portrait')
            ->setOptions([
                'defaultFont' => 'DejaVu Sans',
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
            ]);
    }

    public function generateMonthlyReport($year, $month)
    {
        $startDate = Carbon::create($year, $month, 1);
        $endDate = $startDate->copy()->endOfMonth();

        return $this->generateForPeriod(
            sprintf('Měsíční přehled - %s %s', 
                Carbon::parse($startDate)->format('F'), 
                $year
            ),
            $startDate->format('Y-m-d'),
            $endDate->format('Y-m-d')
        );
    }

    public function downloadInvoice($content, $filename)
    {
        
        Storage::disk('temp')->put($filename, $content);
        return Storage::disk('temp')->download($filename);
    }
}
