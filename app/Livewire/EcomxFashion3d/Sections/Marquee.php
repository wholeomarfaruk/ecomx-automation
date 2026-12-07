<?php

namespace App\Livewire\EcomxFashion3d\Sections;

use App\Support\EcomxFashion3d\PageSectionConfigRegistry;
use Livewire\Component;

/** Eager (not #[Lazy]) — sits directly under Hero, so it should appear immediately too, not pop in after. */
class Marquee extends Component
{
    protected const DEFAULT_ITEMS = [
        '⚡ Flash Sale live now',
        'New drops every week',
        'bKash · Nagad · COD',
        'Made in Bangladesh',
    ];

    public array $items = [];

    public function mount(): void
    {
        $config = PageSectionConfigRegistry::find('home', 'marquee');

        $this->items = ! empty($config['items'])
            ? array_values(array_filter(array_column($config['items'], 'text')))
            : static::DEFAULT_ITEMS;
    }

    public function render()
    {
        return view('ecomx-fashion3d.livewire.sections.marquee');
    }
}
