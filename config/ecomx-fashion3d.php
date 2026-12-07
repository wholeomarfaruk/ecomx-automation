<?php

return [
    // Active theme slug — matches storage/app/private/themes/{theme}/page-sections.json
    // and the theme's identity in resources/{theme}/theme.json.
    'active_theme' => 'ecomx-anyniche',

    // Fallback store name when Site Settings has no site_name (see Brand::name()).
    'brand' => '3D Fashion',
    'phone' => '+8801700000000',
    'unsplash' => 'https://images.unsplash.com/',
    'palettes' => ['terracotta','rust','midnight','coral','peach','blush','sage','olive','wine','slate'],
    'trust' => [
        ['val'=>'40,000+','label'=>'Happy customers, 64 districts'],
        ['val'=>'★ 4.8 / 5','label'=>'From 2,314 verified reviews'],
        ['val'=>'24–48h','label'=>'Delivery inside Dhaka'],
        ['val'=>'100%','label'=>'Authenticity guaranteed'],
    ],

    // Registry of reusable, lazy-loaded Livewire section components.
    // key => Livewire component tag name (App\Livewire\EcomxFashion3d\Sections\*).
    'sections' => [
        'hero'          => 'ecomx-fashion3d.sections.hero',
        'marquee'       => 'ecomx-fashion3d.sections.marquee',
        'categories'    => 'ecomx-fashion3d.sections.categories',
        'flash-sale'    => 'ecomx-fashion3d.sections.flash-sale',
        'promo-strip'   => 'ecomx-fashion3d.sections.promo-strip',
        'trending'      => 'ecomx-fashion3d.sections.trending',
        'shop-by-style' => 'ecomx-fashion3d.sections.shop-by-style',
        'product-grid'  => 'ecomx-fashion3d.sections.product-grid',
        'reviews'       => 'ecomx-fashion3d.sections.reviews',
        'instagram'     => 'ecomx-fashion3d.sections.instagram',
        'why-faq'       => 'ecomx-fashion3d.sections.why-faq',
    ],

    // Registry of pages for this theme: key => [label, icon, route, sections].
    // 'sections' is the ordered list of section keys (from 'sections' above)
    // rendered on that page.
    'pages' => [
        'home' => [
            'label' => 'Home',
            'icon' => 'icon-home',
            'route' => 'home',
            'sections' => [
                'hero',
                'marquee',
                'categories',
                'flash-sale',
                'promo-strip',
                'trending',
                'shop-by-style',
                'product-grid',
                'reviews',
                'why-faq',
            ],
        ],
        'shop' => [
            'label' => 'Shop',
            'icon' => 'icon-grid',
            'route' => 'shop',
            'sections' => [],
        ],
        'category' => [
            'label' => 'Category',
            'icon' => 'icon-layers',
            'route' => 'category',
            'sections' => [],
        ],
        'product' => [
            'label' => 'Product',
            'icon' => 'icon-box',
            'route' => 'product',
            'sections' => [
                'why-faq',
            ],
        ],
        'reviews' => [
            'label' => 'Reviews',
            'icon' => 'icon-star',
            'route' => 'reviews',
            'sections' => [],
        ],
        'track' => [
            'label' => 'Track Order',
            'icon' => 'icon-truck',
            'route' => 'track',
            'sections' => [],
        ],
        'checkout' => [
            'label' => 'Checkout',
            'icon' => 'icon-shopping-cart',
            'route' => 'checkout',
            'sections' => [],
        ],
        // Not a storefront page — only gives the site-wide footer an editor
        // (Admin > Frontend > Footer > footer > Edit). Fields: SectionSchema 'footer'.
        'footer' => [
            'label' => 'Footer',
            'icon' => 'icon-layout',
            'route' => 'home',
            'sections' => [
                'footer',
            ],
        ],
    ],
];
