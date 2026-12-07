<div>
    {{-- All three below load on-mount ('lazy' => 'on-load'), not on scroll --}}
    {{-- intersection, so they start fetching right after the page loads and --}}
    {{-- are ready (or close to it) by the time the visitor scrolls to them. --}}

    {{-- 3D stage hero (full width, carries its own breadcrumb) + details: above-the-fold, loads immediately after shell paints --}}
    <livewire:ecomx-fashion3d.product-gallery-buy-box :product-id="$productId" :key="'gallery-'.$productId" lazy="on-load" />

<div class="container section">
    {{-- REVIEWS: lazy-loaded with its own skeleton; owns its own rating summary + write-review form --}}
    <livewire:ecomx-fashion3d.product-reviews-slider :product-id="$productId" :key="'reviews-'.$productId" lazy="on-load" />

    {{-- RELATED carousel: below the fold, loads on-mount, no scroll-wait --}}
    <livewire:ecomx-fashion3d.product-related-carousel :product-id="$productId" :key="'related-'.$productId" lazy="on-load" />
</div>

    {{-- Admin-managed sections for the product page (config('ecomx-fashion3d.pages.product') --}}
    {{-- + Admin > Page Sections), below the product itself — e.g. the FAQ. --}}
    @foreach($sections as $section)
        @livewire(
            config(\App\Support\EcomxFashion3d\ActiveTheme::slug() . ".sections.$section"),
            $this->sectionParams($section, 'product'),
            key('product-' . $section)
        )
    @endforeach

    <x-marketing.events :events="$marketingEvents" />
</div>
