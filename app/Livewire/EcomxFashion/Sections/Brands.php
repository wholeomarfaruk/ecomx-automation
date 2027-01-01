<?php

namespace App\Livewire\EcomxFashion\Sections;

use App\Models\Brand;
use App\Support\EcomxFashion\PageSectionConfigRegistry;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Brand tiles (logo, or the name when there's none), each opening the shop
 * filtered to that brand. Only active brands with an active product are
 * listed, in the admin's brand order; with none the section stays hidden.
 */
#[Lazy]
class Brands extends Component
{
    protected const DEFAULT_KICKER = 'Our brands';
    protected const DEFAULT_HEADING = 'Shop by brand';
    protected const DEFAULT_LIMIT = 12;

    /** Which copy of this section it is ('brands', 'brands--2', …) — picks its saved content. */
    #[Locked]
    public string $sectionKey = 'brands';

    public function mount(string $sectionKey = 'brands'): void
    {
        $this->sectionKey = $sectionKey;
    }

    public function placeholder()
    {
        return view('ecomx-fashion.livewire.sections.skeletons.brands');
    }

    public function render()
    {
        $config = PageSectionConfigRegistry::find('home', $this->sectionKey) ?? [];

        $brands = Brand::active()
            ->whereHas('products', fn ($q) => $q->where('status', 'active'))
            ->when(($config['source'] ?? 'all') === 'featured', fn ($q) => $q->where('featured', true))
            ->with('logoImage.items', 'coverImage.items')
            ->withCount(['products' => fn ($q) => $q->where('status', 'active')])
            ->limit((int) ($config['limit'] ?? 0) ?: static::DEFAULT_LIMIT)
            ->get()
            ->map(fn (Brand $b) => [
                'name' => $b->name,
                'logo' => $b->logoUrl(),
                'url' => route('ecomx-fashion.shop', ['brand' => [$b->slug]]),
                'count' => $b->products_count . ' ' . ($b->products_count === 1 ? 'piece' : 'pieces'),
            ]);

        return view('ecomx-fashion.livewire.sections.brands', [
            'kicker' => ($config['kicker'] ?? '') ?: static::DEFAULT_KICKER,
            'heading' => ($config['heading'] ?? '') ?: static::DEFAULT_HEADING,
            'slider' => ($config['layout'] ?? 'grid') === 'slider',
            'brands' => $brands,
        ]);
    }
}
