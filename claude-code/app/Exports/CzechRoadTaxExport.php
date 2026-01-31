<?php

namespace App\Exports;

use App\Models\Trip;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CzechRoadTaxExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithTitle, ShouldAutoSize
{
    protected $vehicleId;
    protected $dateFrom;
    protected $dateTo;
    protected $format;

    public function __construct($vehicleId = null, $dateFrom = null, $dateTo = null, $format = 'excel')
    {
        $this->vehicleId = $vehicleId;
        $this->dateFrom = $dateFrom ?? now()->startOfYear()->format('Y-m-d');
        $this->dateTo = $dateTo ?? now()->format('Y-m-d');
        $this->format = $format;
    }

    public function collection()
    {
        return Trip::with(['vehicle', 'driver'])
            ->where('company_id', Auth::user()->company_id)
            ->where('start_at', '>=', $this->dateFrom)
            ->where('start_at', '<=', $this->dateTo . ' 23:59:59')
            ->when($this->vehicleId, function ($query) {
                return $query->where('vehicle_id', $this->vehicleId);
            })
            ->where('purpose', 'business')
            ->orderBy('start_at', 'asc')
            ->get();
    }

    public function headings(): array
    {
        return [
            'Datum',
            'Čas výjezdu',
            'Čas návratu',
            'Vozidlo (SPZ)',
            'Řidič',
            'Místo začátku cesty',
            'Místo konce cesty',
            'Počáteční stav počítadla km',
            'Konečný stav počítadla km',
            'Počet ujetých km',
            'Účel cesty',
            'Zákazník',
            'Poznámka',
        ];
    }

    public function map($trip): array
    {
        return [
            $trip->start_at->format('d.m.Y'),
            $trip->start_at->format('H:i'),
            $trip->end_at ? $trip->end_at->format('H:i') : '',
            $trip->vehicle->license_plate,
            $trip->driver->first_name . ' ' . $trip->driver->last_name,
            $trip->start_location . ($trip->start_address ? ", {$trip->start_address}" : '') . ($trip->start_city ? ", {$trip->start_city}" : ''),
            $trip->end_location . ($trip->end_address ? ", {$trip->end_address}" : '') . ($trip->end_city ? ", {$trip->end_city}" : ''),
            $trip->start_odometer,
            $trip->end_odometer ?? '',
            $trip->end_odometer ? ($trip->end_odometer - $trip->start_odometer) : '',
            $this->getPurposeText($trip->business_purpose),
            $trip->client_name ?? '',
            $trip->notes ?? '',
        ];
    }

    protected function getPurposeText($purpose)
    {
        if (empty($purpose)) {
            return 'Pracovní cesta';
        }
        
        return mb_substr($purpose, 0, 100);
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:M1')->getFont()->setBold(true);
        $sheet->getStyle('A1:M1')->getAlignment()->setHorizontal('center');
        $sheet->getStyle('A1:M1')->getFill()
            ->setFillType('solid')
            ->getStartColor()->setARGB('FFE5E5E5');
        
        $sheet->setTitle('Cestovní kniha');
    }

    public function title(): string
    {
        return 'Cestovní kniha - Silniční daň Účet ' . 
               
               $this->dateFrom . ' - ' . $this->dateTo;
    }
}