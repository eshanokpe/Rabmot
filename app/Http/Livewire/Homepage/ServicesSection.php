<?php

namespace App\Http\Livewire\Homepage;

use Livewire\Component;

class ServicesSection extends Component
{
    public $services = [];

    public function mount()
    {
        $this->services = [
            [
                'id' => 'driver-license',
                'title' => "Driver's License",
                'icon' => 'fa-id-card',
                'route' => 'driver-license',
                'description' => "Get a new licence or renew an existing one, no queues required"
            ],
            [
                'id' => 'vehicle-registration',
                'title' => 'Vehicle Registration',
                'icon' => 'fa-car',
                'route' => 'vehicle-registration',
                'description' => 'Register your car or renew your registration, we handle everything'
            ],
            [
                'id' => 'change-ownership',
                'title' => 'Change Ownership',
                'icon' => 'fa-exchange-alt',
                'route' => 'change-ownership',
                'description' => 'Got a used car? We sort the ownership transfer paperwork for you'
            ],
            [
                'id' => 'international-license',
                'title' => 'International License',
                'icon' => 'fa-globe',
                'route' => 'int-drivers-license',
                'description' => 'Get a new international driving permit or renew yours quickly'
            ],
            [
                'id' => 'dealer-plate',
                'title' => 'Dealer Plate Number',
                'icon' => 'fa-tags',
                'route' => 'dealer-plate-number',
                'description' => 'Register or renew your dealer plate without the stress'
            ],
            [
                'id' => 'vehicle-renewal',
                'title' => 'Vehicle Renewal',
                'icon' => 'fa-sync-alt',
                'route' => 'vehicle-renewal',
                'description' => 'Renew your vehicle licence before it expires, delivered to your door'
            ],
        ];
    }

    public function render()
    {
        return view('livewire.homepage.services-section');
    }
}