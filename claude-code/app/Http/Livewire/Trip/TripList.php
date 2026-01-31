<?php

namespace App\Http\Livewire\Trip;

use App\Models\Trip;
use App\Models\Vehicle;
use App\Models\Driver;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;

class TripList extends Component
{
    use WithPagination;

    public $vehicles = [];
    public $drivers = [];
    public $selectedVehicle = null;
    public $selectedDriver = null;
    public $selectedStatus = 'all';
    public $selectedPurpose = 'all';
    public $dateFrom = null;
    public $dateTo = null;
    
    protected $paginationTheme = 'bootstrap';
    
    protected $listeners = ['tripStarted' => '$refresh', 'tripCompleted' => '$refresh'];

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

    public function getTripsProperty()
    {
        return Trip::with(['vehicle', 'driver.user', 'driver', 'verifiedBy'])
            ->where('company_id', Auth::user()->company_id)
            ->when($this->selectedVehicle, function ($query) {
                return $query->where('vehicle_id', $this->selectedVehicle);
            })
            ->when($this->selectedDriver, function ($query) {
                return $query->where('driver_id', $this->selectedDriver);
            })
            ->when($this->selectedStatus !== 'all', function ($query) {
                return $query->where('status', $this->selectedStatus);
            })
            ->when($this->selectedPurpose !== 'all', function ($query) {
                return $query->where('purpose', $this->selectedPurpose);
            })
            ->when($this->dateFrom, function ($query) {
                return $query->where('start_at', '>=', $this->dateFrom);
            })
            ->when($this->dateTo, function ($query) {
                return $query->where('start_at', '<=', $this->dateTo . ' 23:59:59');
            })
            ->orderBy('start_at', 'desc')
            ->paginate(10);
    }

    public function verifyTrip($tripId)
    {
        $trip = Trip::findOrFail($tripId);
        $this->authorize('update', $trip);

        $trip->update([
            'status' => 'verified',
            'verified_by' => Auth::id(),
            'verified_at' => now(),
        ]);

        session()->flash('message', 'Cesta byla ověřena.');
    }

    public function export($format = 'pdf')
    {
        return redirect()->route('reports.trips', [
            'format' => $format,
            'vehicle' => $this->selectedVehicle,
            'driver' => $this->selectedDriver,
            'from' => $this->dateFrom,
            'to' => $this->dateTo,
            'purpose' => $this->selectedPurpose,
        ]);
    }

    public function render()
    {
        return view('livewire.trip.trip-list', [
            'trips' => $this->trips,
        ]);
    }
}