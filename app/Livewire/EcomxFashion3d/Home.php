<?php

namespace App\Livewire\EcomxFashion3d;

use App\Livewire\EcomxFashion3d\Concerns\RendersPageSections;
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('ecomx-fashion3d.layouts.ecomx_fashion3d')]
class Home extends Component
{
    use RendersPageSections;

    public function render()
    {
        return view('ecomx-fashion3d.livewire.home', [
            'sections' => $this->activeSections('home'),
        ]);
    }
}
