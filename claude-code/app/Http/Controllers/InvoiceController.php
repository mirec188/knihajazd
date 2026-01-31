<?php

namespace App\Http\Controllers;

use App\Services\BusinessTripInvoiceService;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index()
    {
        return view('invoices.index');
    }

    public function generate(Request $request)
    {
        $request->validate([
            'client_name' => 'required|string|max:255',
            'driver_id' => 'required|exists:drivers,id',
            'vehicle_id' => 'required|exists:vehicles,id',
            'period_type' => 'required|in:custom,monthly',
            'date_from' => 'required|date',
            'date_to' => 'required|date|after:date_from',
            'format' => 'nullable|in:pdf,excel',
        ]);

        $service = new BusinessTripInvoiceService(
            auth()->user()->company,
            $request->client_name
        );

        $driver = \App\Models\Driver::find($request->driver_id);
        $vehicle = \App\Models\Vehicle::find($request->vehicle_id);

        if ($request->period_type === 'monthly') {
            $pdf = $service->generateMonthlyReport(
                Carbon::parse($request->date_from)->year,
                Carbon::parse($request->date_from)->month
            );
            $filename = "business-trip-invoice-{$driver->last_name}-" . 
                        Carbon::parse($request->date_from)->format('Y-m') . 
                        '.pdf';
        } else {
            $pdf = $service->generateForDriver(
                $driver,
                $vehicle,
                $request->client_name,
                $request->date_from,
                $request->date_to
            );
            $filename = "business-trip-invoice-{$driver->last_name}-{$request->date_from}-{$request->date_to}.pdf";
        }

        return $pdf->download($filename);
    }

    public function download($invoice)
    {
        return response()->download(storage_path('app/temp/' . $invoice));
    }
}