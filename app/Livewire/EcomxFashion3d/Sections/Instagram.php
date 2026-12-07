<?php

namespace App\Livewire\EcomxFashion3d\Sections;

use App\Support\EcomxFashion3d\Catalog;
use Livewire\Attributes\Lazy;
use Livewire\Component;

#[Lazy]
class Instagram extends Component
{
    public function placeholder()
    {
        return view('ecomx-fashion3d.livewire.sections.skeletons.instagram');
    }

    public function render()
    {
        return view('ecomx-fashion3d.livewire.sections.instagram', [
            'instagram' => Catalog::instagram(),
        ]);
    }
}
