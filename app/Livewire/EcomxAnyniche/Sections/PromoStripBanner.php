<?php

namespace App\Livewire\EcomxAnyniche\Sections;

use App\Support\EcomxAnyniche\PageSectionConfigRegistry;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Single full-width promo banner strip — ported from
 * juwel-trade-corporation's PromoStripSection. Admin-managed via a
 * media_list field (this project has no Banner model).
 */
#[Lazy]
class PromoStripBanner extends Component
{
    public ?string $image = null;

    public string $link = '';

    /** Which copy of this section it is ('promo-strip-banner', 'promo-strip-banner--2', …) — picks its saved content. */
    #[Locked]
    public string $sectionKey = 'promo-strip-banner';

    public function mount(string $sectionKey = 'promo-strip-banner'): void
    {
        $this->sectionKey = $sectionKey;

        $config = PageSectionConfigRegistry::find('home', $sectionKey);
        $banner = $config['banner'][0] ?? null;

        $this->image = $banner['url'] ?? null;
        $this->link = $banner['link'] ?? '';
    }

    public function placeholder()
    {
        return view('ecomx-anyniche.livewire.sections.skeletons.promo-strip-banner');
    }

    public function render()
    {
        return view('ecomx-anyniche.livewire.sections.promo-strip-banner');
    }
}
