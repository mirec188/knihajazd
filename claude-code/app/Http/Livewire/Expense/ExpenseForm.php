<?php

namespace App\Http\Livewire\Expense;

use App\Models\Expense;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\FuelReceipt;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ExpenseForm extends Component
{
    use WithFileUploads;

    public $vehicle_id;
    public $driver_id;
    public $trip_id;
    public $type = 'fuel';
    public $amount;
    public $expense_date;
    public $currency = 'CZK';
    public $gas_station = '';
    public $supplier_name = '';
    public $supplier_address = '';
    public $supplier_city = '';
    public $fuel_quantity;
    public $fuel_type = 'diesel';
    public $description = '';
    public $receipt;
    public $receipt_number = '';
    public $fuel_price_per_liter;
    
    protected $rules = [
        'vehicle_id' => 'required|exists:vehicles,id',
        'driver_id' => 'nullable|exists:drivers,id',
        'trip_id' => 'nullable|exists:trips,id',
        'type' => 'required|in:fuel,fuel_advance,maintenance,repair,toll,parking,highway,insurance,tax,other',
        'amount' => 'required|numeric|min:0',
        'expense_date' => 'required|date',
        'currency' => 'required|string|size:3',
        'gas_station' => 'required_if:type,fuel|nullable|string|max:255',
        'fuel_quantity' => 'required_if:type,fuel|nullable|numeric|min:0',
        'fuel_type' => 'required_if:type,fuel|nullable|string|max:50',
        'fuel_price_per_liter' => 'required_if:type,fuel|nullable|numeric|min:0',
        'supplier_name' => 'nullable|string|max:255',
        'supplier_address' => 'nullable|string|max:500',
        'supplier_city' => 'nullable|string|max:100',
        'description' => 'nullable|string|max:1000',
        'receipt' => 'nullable|file|max:5120|mimes:pdf,jpg,jpeg,png',
        'receipt_number' => 'nullable|string|max:100',
    ];

    protected $validationAttributes = [
        'vehicle_id' => 'vozidlo',
        'driver_id' => 'řidič',
        'amount' => 'částka',
        'expense_date' => 'datum výdaje',
        'gas_station' => 'čerpací stanice',
        'fuel_quantity' => 'množství paliva',
        'fuel_type' => 'typ paliva',
        'receipt_number' => 'číslo dokladu',
    ];

    public function mount()
    {
        $this->expense_date = today()->format('Y-m-d');
    }

    public function updatedFuelPricePerLiter()
    {
        if ($this->fuel_quantity && $this->fuel_price_per_liter) {
            $this->amount = number_format($this->fuel_quantity * $this->fuel_price_per_liter, 2, '.', '');
        }
    }

    public function updatedFuelQuantity()
    {
        if ($this->fuel_quantity && $this->fuel_price_per_liter) {
            $this->amount = number_format($this->fuel_quantity * $this->fuel_price_per_liter, 2, '.', '');
        }
    }

    public function updatedType()
    {
        if ($this->type !== 'fuel') {
            $this->gas_station = '';
            $this->fuel_quantity = null;
            $this->fuel_type = '';
            $this->fuel_price_per_liter = null;
        } else {
            $this->fuel_type = 'diesel';
        }
    }

    public function saveExpense()
    {
        $validated = $this->validate();

        
        if ($this->receipt) {
            $path = $this->receipt->store('receipts', 'public');
            $validated['receipt_path'] = $path;
            $validated['receipt_filename'] = $this->receipt->getClientOriginalName();
            $validated['receipt_mime_type'] = $this->receipt->getMimeType();
            $validated['receipt_file_size'] = $this->receipt->getSize();
        }

        $expense = Expense::create([
            'company_id' => Auth::user()->company_id,
            'vehicle_id' => $validated['vehicle_id'],
            'driver_id' => $validated['driver_id'],
            'trip_id' => $validated['trip_id'],
            'type' => $validated['type'],
            'amount' => $validated['amount'],
            'expense_date' => $validated['expense_date'],
            'currency' => $validated['currency'],
            'gas_station' => $validated['gas_station'],
            'supplier_name' => $validated['supplier_name'],
            'supplier_address' => $validated['supplier_address'],
            'supplier_city' => $validated['supplier_city'],
            'fuel_quantity' => $validated['fuel_quantity'],
            'fuel_type' => $validated['fuel_type'],
            'description' => $validated['description'],
            'receipt_path' => $validated['receipt_path'] ?? null,
            'receipt_filename' => $validated['receipt_filename'] ?? null,
            'receipt_mime_type' => $validated['receipt_mime_type'] ?? null,
            'receipt_file_size' => $validated['receipt_file_size'] ?? null,
            'receipt_number' => $validated['receipt_number'],
        ]);

        // Fuel receipt handling for fuel expenses
        if ($validated['type'] === 'fuel' && isset($validated['receipt_path'])) {
            FuelReceipt::create([
                'company_id' => Auth::user()->company_id,
                'vehicle_id' => $validated['vehicle_id'],
                'driver_id' => $validated['driver_id'],
                'expense_id' => $expense->id,
                'receipt_date' => $validated['expense_date'],
                'receipt_number' => $validated['receipt_number'],
                'total_amount' => $validated['amount'],
                'fuel_quantity' => $validated['fuel_quantity'],
                'fuel_type' => $validated['fuel_type'],
                'price_per_liter' => $validated['fuel_price_per_liter'],
                'gas_station_name' => $validated['gas_station'],
                'receipt_filename' => $validated['receipt_filename'] ?? null,
                'receipt_path' => $validated['receipt_path'] ?? null,
                'receipt_mime_type' => $validated['receipt_mime_type'] ?? null,
                'receipt_file_size' => $validated['receipt_file_size'] ?? null,
            ]);
        }

        $this->reset(['amount', 'gas_station', 'fuel_quantity', 'fuel_price_per_liter', 'description', 'receipt']);
        
        $this->emit('expenseSaved', $expense->id);
        session()->flash('message', 'Výdaj byl úspěšně zaznamenán.');
    }

    public function render()
    {
        $vehicles = Vehicle::where('company_id', Auth::user()->company_id)
            ->whereNull('deleted_at')
            ->orderBy('license_plate')
            ->get();
            
        $drivers = Driver::where('company_id', Auth::user()->company_id)
            ->whereNull('deleted_at')
            ->orderBy('last_name')->orderBy('first_name')
            ->get();

        $trips = Trip::where('company_id', Auth::user()->company_id)
            ->when($this->vehicle_id, function ($query) {
                return $query->where('vehicle_id', $this->vehicle_id);
            })
            ->when($this->driver_id, function ($query) {
                return $query->where('driver_id', $this->driver_id);
            })
            ->orderBy('start_at', 'desc')
            ->take(10)
            ->get();

        return view('livewire.expense.expense-form', [
            'vehicles' => $vehicles,
            'drivers' => $drivers,
            'trips' => $trips,
        ]);
    }
}