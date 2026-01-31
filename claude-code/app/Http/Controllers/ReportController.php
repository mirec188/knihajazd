<?php

namespace App\Http\Controllers;

use App\Exports\CzechRoadTaxExport;
use App\Exports\SlovakMotorTaxExport;
use App\Exports\FuelReceiptSummaryExport;
use Illuminate\Http\Request;
use Excel;
use PDF;
use Carbon\Carbon;

class ReportController extends Controller
{
    public function czechTax()
    {
        return view('reports.czech-tax');
    }

    public function slovakTax()
    {
        return view('reports.slovak-tax');
    }

    public function exportTaxReport(Request $request)
    {
        $request->validate([
            'type' => 'required|in:czech,slovak',
            'vehicle_id' => 'nullable|exists:vehicles,id',
            'date_from' => 'required|date',
            'date_to' => 'required|date|after:date_from',
            'format' => 'required|in:excel,pdf',
        ]);

        $vehicleId = $request->vehicle_id;
        $dateFrom = $request->date_from;
        $dateTo = $request->date_to;

        if ($request->type === 'czech') {
            $export = new CzechRoadTaxExport($vehicleId, $dateFrom, $dateTo);
            $filename = "cestovni-kniga-silnicni-dan-{$dateFrom}-{$dateTo}.xlsx";
            $reportName = "Cestovní kniha - Silniční daň";
        } else {
            $export = new SlovakMotorTaxExport($vehicleId, $dateFrom, $dateTo);
            $filename = "motorove-vozidla-dan-{$dateFrom}-{$dateTo}.xlsx";
            $reportName = "Motorové vozidlá - Daň z motorových vozidiel";
        }

        if ($request->format === 'pdf') {
            return $this->generatePdfReport($export, $reportName, $dateFrom, $dateTo);
        }

        return Excel::download($export, $filename);
    }

    public function exportFuelReport(Request $request)
    {
        $request->validate([
            'vehicle_id' => 'nullable|exists:vehicles,id',
            'date_from' => 'required|date',
            'date_to' => 'required|date|after:date_from',
            'format' => 'required|in:excel,pdf',
        ]);

        $export = new FuelReceiptSummaryExport(
            $request->vehicle_id, 
            $request->date_from, 
            $request->date_to
        );

        $filename = "fuel-report-{$request->date_from}-{$request->date_to}.xlsx";
        
        return Excel::download($export, $filename);
    }

    public function exportVehicleReport(Request $request, $vehicle)
    {
        $vehicle = \App\Models\Vehicle::findOrFail($vehicle);
        
        $request->validate([
            'date_from' => 'required|date',
            'date_to' => 'required|date|after:date_from',
        ]);

        $export = new VehicleDetailReportExport(
            $vehicle->id,
            $request->date_from,
            $request->date_to
        );

        $filename = "vehicle-report-{$vehicle->license_plate}-{$request->date_from}-{$request->date_to}.xlsx";
        
        return Excel::download($export, $filename);
    }

    protected function generatePdfReport($export, $reportName, $dateFrom, $dateTo)
    {
        // For PDF reports, we'll create a custom view
        $trips = $export->collection();
        
        $data = [
            'reportName' => $reportName,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'trips' => $trips,
            'generatedAt' => Carbon::now()->format('d.m.Y H:i'),
            'company' => auth()->user()->company,
        ];

        $pdf = PDF::loadView('reports.charts.road.tax.pdf', $data)
            ->setPaper('A4', 'landscape')
            ->setOptions(['defaultFont' => 'DejaVu Sans']);

        $filename = "road-tax-report-{$dateFrom}-{$dateTo}.pdf";
        
        return $pdf->download($filename);
    }
}