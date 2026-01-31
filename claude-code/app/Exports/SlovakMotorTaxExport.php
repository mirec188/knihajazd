<?php

namespace App\Exports;

use App\Models\Trip;
use App\Models\Vehicle;
use App\Models\Expense;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SlovakMotorTaxExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithTitle, ShouldAutoSize
{
    protected $vehicleId;
    protected $dateFrom;
    protected $dateTo;

    public function __construct($vehicleId = null, $dateFrom = null, $dateTo = null)
    {
        $this->vehicleId = $vehicleId;
        $this->dateFrom = $dateFrom ?? now()->startOfYear()->format('Y-m-d');
        $this->dateTo = $dateTo ?? now()->format('Y-m-d');
    }

    public function collection()
    {
        return Vehicle::where('company_id', Auth::user()->company_id)
            ->when($this->vehicleId, function ($query) {
                return $query->where('id', $this->vehicleId);
            })
            ->with(['trips' => function ($query) {
                $query->where('start_at', '>=', $this->dateFrom)
                    ->where('start_at', '<=', $this->dateTo . ' 23:59:59')
                    ->where('purpose', 'business')
                    ->whereNotNull('end_odometer')
                    ->orderBy('start_at', 'asc');
            }])
            ->where(function ($query) {
                $query->whereHas('trips', function ($q) {
                    $q->where('start_at', '>=', $this->dateFrom)
                        ->where('start_at', '<=', $this->dateTo . ' 23:59:59')
                        ->where('purpose', 'business');
                });
            })
            ->get();
    }

    public function headings(): array
    {
        return [
            'Vozidlo',
            'EČV',
            'VIN',
            'Typ vozidla',
            'Hmotnosť [kg]',
            'Počet najazdených km',
            'Spotreba PHM na 100km',
            'Štátna príslušnosť',
            'Palivo',
            'Prevádzka štátu',
            'Počet dní prevádzky v mesiaci',
        ];
    }

    public function map($vehicle): array
    {
        $totalDistance = $vehicle->trips->sum(function ($trip) {
            return $trip->end_odometer - $trip->start_odometer;
        });

        $totalFuel = FuelReceipt::where('vehicle_id', $vehicle->id)
            ->where('receipt_date', '>=', $this->dateFrom)
            ->where('receipt_date', '<=', $this->dateTo)
            ->sum('fuel_quantity');

        $fuelConsumption = $totalDistance > 0 ? ($totalFuel / $totalDistance) * 100 : 0;

        return [
            $vehicle->make . ' ' . $vehicle->model,
            $vehicle->license_plate,
            $vehicle->vin,
            $vehicle->category,
            $vehicle->kerb_weight,
            round($totalDistance, 1),
            round($fuelConsumption, 2),
            $vehicle->country ?? 'SK',
            $vehicle->fuel_type,
            'Slovenská republika',
            $this->calculateUsageDays($vehicle),
        ];
    }

    private function calculateUsageDays($vehicle)
    {
        $trips = $vehicle->trips->groupBy(function ($trip) {
            return $trip->start_at->format('Y-m');
        });

        $usageByMonth = [];
        foreach ($trips as $month => $monthTrips) {
            $usageByMonth[$month] = $monthTrips->count();
        }

        return json_encode($usageByMonth);
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:K1')->getFont()->setBold(true);
        $sheet->getStyle('A1:K1')->getAlignment()->setHorizontal('center');
        $sheet->getStyle('A1:K1')->getFill()
            ->setFillType('solid')
            ->getStartColor()->setARGB('FFE5E5E5');
        
        $sheet->setTitle('Daň z motorových vozidiel');
    }

    public function title(): string
    {
        return 'Motorové vozidlá - Daň z motorových vozidiel';
    }
}