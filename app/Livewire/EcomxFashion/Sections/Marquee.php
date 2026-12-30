<?php

namespace App\Livewire\EcomxFashion\Sections;

use App\Support\EcomxFashion\PageSectionConfigRegistry;
use Livewire\Attributes\Locked;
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

    /** Which copy of this section it is ('marquee', 'marquee--2', …) — picks its saved content. */
    #[Locked]
    public string $sectionKey = 'marquee';

    public function mount(string $sectionKey = 'marquee'): void
    {
        $this->sectionKey = $sectionKey;

        $config = PageSectionConfigRegistry::find('home', $sectionKey);

        $this->items = ! empty($config['items'])
            ? array_values(array_filter(array_column($config['items'], 'text')))
            : static::DEFAULT_ITEMS;
    }

    public function render()
    {
        return view('ecomx-fashion.livewire.sections.marquee');
    }
}
