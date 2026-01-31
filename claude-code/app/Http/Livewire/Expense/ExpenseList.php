<?php

namespace App\Http\Livewire\Expense;

use App\Models\Expense;
use App\Models\Vehicle;
use App\Models\Driver;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;

class ExpenseList extends Component
{
    use WithPagination;

    public $vehicles = [];
    public $drivers = [];
    public $selectedVehicle = null;
    public $selectedDriver = null;
    public $selectedType = 'all';
    public $dateFrom = null;
    public $dateTo = null;
    
    protected $paginationTheme = 'bootstrap';

    public function mount()
    {
        $this->vehicles = Vehicle::where('company_id', Auth::user()->company_id)
            ->orderBy('license_plate')
            ->get();
            
        $this->drivers = Driver::where('company_id', Auth::user()->company_id)
            ->orderBy('last_name')->orderBy('first_name')
            ->get();
            
        $this->dateFrom = now()->startOfMonth()->format('Y-m-d');
        $this->dateTo = now()->format('Y-m-d');
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function getExpensesProperty()
    {
        return Expense::with(['vehicle', 'driver', 'trip', 'verifiedBy'])
            ->where('company_id', Auth::user()->company_id)
            ->when($this->selectedVehicle, function ($query) {
                return $query->where('vehicle_id', $this->selectedVehicle);
            })
            ->when($this->selectedDriver, function ($query) {
                return $query->where('driver_id', $this->selectedDriver);
            })
            ->when($this->selectedType !== 'all', function ($query) {
                return $query->where('type', $this->selectedType);
            })
            ->when($this->dateFrom, function ($query) {
                return $query->where('expense_date', '>=', $this->dateFrom);
            })
            ->when($this->dateTo, function ($query) {
                return $query->where('expense_date', '<=', $this->dateTo);
            })
            ->orderBy('expense_date', 'desc')
            ->paginate(10);
    }

    public function verifyExpense($expenseId)
    {
        $expense = Expense::findOrFail($expenseId);
        $this->authorize('update', $expense);

        $expense->update([
            'is_verified' => true,
            'verified_by' => Auth::id(),
            'verified_at' => now(),
        ]);

        session()->flash('message', 'Výdaj byl ověřen.');
    }

    public function exportExcel($type = 'excel')
    {
        return redirect()->route('reports.export-fuel', [
            'format' => 'excel',
            'vehicle' => $this->selectedVehicle,
            'driver' => $this->selectedDriver,
            'from' => $this->dateFrom,
            'to' => $this->dateTo,
        ]);
    }

    public function render()
    {
        return view('livewire.expense.expense-list', [
            'expenses' => $this->expenses,
        ]);
    }
}