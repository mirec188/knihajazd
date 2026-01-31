<?php

namespace App\Http\Livewire\Trip;

use App\Models\Trip;
use App\Models\Vehicle;
use App\Models\Driver;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Auth;

class TripForm extends Component
{
    use WithFileUploads;

    public Vehicle $vehicle;
    public Driver $driver;
    public $showModal = false;
    
    // Form fields
    public $driver_id;
    public $vehicle_id;
    public $start_at;
    public $start_location;
    public $start_address;
    public $start_city;
    public $start_postal_code;
    public $start_odometer;
    public $business_purpose;
    public $client_name;
    public $purpose = 'business';
    public $notes;
    
    // End trip fields
    public $tripId;
    public $end_at;
    public $end_location;
    public $end_address;
    public $end_city;
    public $end_postal_code;
    public $end_odometer;
    public $fuel_start_level;
    
    protected $rules = [
        'driver_id' => 'required|exists:drivers,id',
        'vehicle_id' => 'required|exists:vehicles,id',
        'start_at' => 'required|date|before_or_equal:now',
        'start_location' => 'required|string|max:255',
        'start_address' => 'nullable|string|max:500',
        'start_city' => 'required|string|max:100',
        'start_postal_code' => 'nullable|string|max:10',
        'start_odometer' => 'required|numeric|min:0',
        'purpose' => 'required|in:business,mixed,private,commute,client_meeting',
        'business_purpose' => 'required_if:purpose,business|nullable|string|max:500',
        'client_name' => 'nullable|string|max:255',
        'notes' => 'nullable|string|max:1000',
    ];
    
    protected $validationAttributes = [
        'start_at' => 'čas odjezdu',
        'start_location' => 'místo odjezdu',
        'start_city' => 'město odjezdu',
        'start_odometer' => 'stav tachometru',
        'purpose' => 'účel cesty',
        'business_purpose' => 'obchodní účel',
        'driver_id' => 'řidič',
        'vehicle_id' => 'vozidlo',
    ];

    public function mount(Vehicle $vehicle = null, Driver $driver = null)
    {
        $this->vehicle = $vehicle;
        $this->driver = $driver;
        $this->company_id = Auth::user()->company_id;
        
        if ($this->vehicle) {
            $this->vehicle_id = $this->vehicle->id;
        }
        
        if ($this->driver) {
            $this->driver_id = $this->driver->id;
        }
        
        $this->start_at = now()->format('Y-m-d\TH:i');
        
        // Get last odometer reading for reference
        $this->loadLastOdometer();
    }

    public function loadLastOdometer()
    {
        if ($this->vehicle_id) {
            $lastTrip = Trip::where('vehicle_id', $this->vehicle_id)
                ->orderBy('start_at', 'desc')
                ->first();
            
            if ($lastTrip) {
                $this->start_odometer = $lastTrip->end_odometer ?? $lastTrip->start_odometer;
            }
        }
    }

    public function startTrip()
    {
        $this->validate();

        $trip = Trip::create([
            'company_id' => Auth::user()->company_id,
            'vehicle_id' => $this->vehicle_id,
            'driver_id' => $this->driver_id,
            'start_at' => $this->start_at,
            'start_location' => $this->start_location,
            'start_address' => $this->start_address,
            'start_city' => $this->start_city,
            'start_postal_code' => $this->start_postal_code,
            'start_odometer' => $this->start_odometer,
            'purpose' => $this->purpose,
            'business_purpose' => $this->business_purpose,
            'client_name' => $this->client_name,
            'notes' => $this->notes,
            'fuel_start_level' => $this->fuel_start_level,
            'status' => 'completed',
        ]);

        $this->reset(['start_at', 'start_location', 'start_address', 'start_city', 'start_postal_code', 'business_purpose', 'client_name', 'notes', 'fuel_start_level']);
        $this->start_at = now()->format('Y-m-d\TH:i');
        
        // Update odometer display
        $this->loadLastOdometer();

        session()->flash('message', 'Cesta byla úspěšně zaznamenána!');
        
        $this->emit('tripStarted', $trip->id);
    }

    public function render()
    {
        $vehicles = Vehicle::where('company_id', Auth::user()->company_id)
            ->whereNull('deleted_at')
            ->orderBy('license_plate')
            ->get();
            
        $drivers = Driver::where('company_id', Auth::user()->company_id)
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->orderBy('last_name')->orderBy('first_name')
            ->get();

        return view('livewire.trip.trip-form', [
            'vehicles' => $vehicles,
            'drivers' => $drivers,
        ]);
    }
}