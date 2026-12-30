<?php

namespace App\Livewire\EcomxAnyniche\Sections;

use App\Support\EcomxAnyniche\PageSectionConfigRegistry;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Grid of promo banners — ported from juwel-trade-corporation's
 * PromosSection. Admin-managed via a media_list field.
 */
#[Lazy]
class PromosGrid extends Component
{
    public array $promos = [];

    /** Which copy of this section it is ('promos-grid', 'promos-grid--2', …) — picks its saved content. */
    #[Locked]
    public string $sectionKey = 'promos-grid';

    public function mount(string $sectionKey = 'promos-grid'): void
    {
        $this->sectionKey = $sectionKey;

        $config = PageSectionConfigRegistry::find('home', $sectionKey);

        $this->promos = array_map(fn (array $item) => [
            'image' => $item['url'] ?? '',
            'link' => $item['link'] ?? '',
        ], $config['promos'] ?? []);
    }

    public function placeholder()
    {
        return view('ecomx-anyniche.livewire.sections.skeletons.promos-grid');
    }

    public function render()
    {
        return view('ecomx-anyniche.livewire.sections.promos-grid');
    }
}
