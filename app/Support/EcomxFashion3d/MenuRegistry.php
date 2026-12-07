<?php

namespace App\Support\EcomxFashion3d;

/**
 * File-backed (no DB) registry of admin-editable navigation menus for this
 * theme. Storage: resources/{active theme}/config/menus.json. Mirrors
 * PageSectionRegistry's read/write pattern (flock + atomic rename) so
 * concurrent admin saves can't corrupt the file.
 *
 * Mirrors App\Support\EcomxAnyniche\MenuRegistry's structure (per-theme
 * duplication is this codebase's existing convention — see ActiveTheme,
 * PageSectionRegistry etc. in this same namespace), adapted to this theme's
 * actual layout: partials/header.blade.php (topbar links + main nav +
 * mobile drawer) and partials/footer.blade.php (three link columns), all
 * previously hardcoded PHP arrays.
 *
 * Five independent menus are tracked, keyed by slug:
 *  - 'topbar'      — the thin promo-bar strip above the header. Defaults to
 *                    what was hardcoded: Track Order / About Us / Contact.
 *  - 'main-nav'    — the header's primary nav row, also reused verbatim by
 *                    the mobile drawer (see header.blade.php's single $nav
 *                    loop driving both). The only menu that renders
 *                    children: one level, as a hover dropdown on desktop and
 *                    an expandable group in the drawer. Defaults to: Shop /
 *                    Pants (Cargo, Joggers) / T-Shirts (Dropshoulder,
 *                    Regular Fit) / Flash Sale.
 *  - 'footer-shop'   — footer "Shop" column. Defaults: New In / Women / Men / Accessories.
 *  - 'footer-about'  — footer "About" column. Defaults: Our Story / Ateliers / Sustainability / Reviews.
 *  - 'footer-help'   — footer "Help" column. Defaults: Track Order / Size Guide / Care Guide / Contact.
 *
 * NOT covered (deliberately, per scope decision): the mega-menu's per-column
 * sub-links (mega-menu.blade.php) are placeholder content — every link
 * points at the same route regardless of label, so there's nothing
 * functional to make admin-editable yet — and the bottom tab bar
 * (bottom-nav.blade.php) is mostly action buttons (search/cart/account),
 * not a navigation link list.
 *
 * Item shape: ['id' => string, 'label' => string, 'icon' => ?string,
 *   'image_id' => ?int, 'url' => string, 'new_tab' => bool, 'children' => Item[]].
 * 'children' holds one level of sub-items (children never have children of
 * their own); only 'main-nav' renders them — the other four menus are flat
 * link lists and ignore any children an admin adds.
 */
class MenuRegistry
{
    public const MENUS = ['topbar', 'main-nav', 'footer-shop', 'footer-about', 'footer-help'];

    public const MENU_LABELS = [
        'topbar' => 'Top bar',
        'main-nav' => 'Main nav',
        'footer-shop' => 'Footer — Shop',
        'footer-about' => 'Footer — About',
        'footer-help' => 'Footer — Help',
    ];

    /** Per-request memoized file contents — see EcomxAnyniche\MenuRegistry for why. */
    protected static ?array $cache = null;

    protected static function path(): string
    {
        return ActiveTheme::resourcePath('config/menus.json');
    }

    protected static function read(): array
    {
        if (static::$cache !== null) {
            return static::$cache;
        }

        $path = static::path();

        if (! file_exists($path)) {
            return static::$cache = [];
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            return [];
        }

        try {
            flock($handle, LOCK_SH);
            $contents = stream_get_contents($handle);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }

        $data = json_decode($contents, true);

        return static::$cache = (is_array($data) ? $data : []);
    }

    protected static function write(array $data): void
    {
        $path = static::path();
        $dir = dirname($path);

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $tmp = $path . '.' . uniqid('', true) . '.tmp';
        file_put_contents($tmp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        rename($tmp, $path);
        static::$cache = null;
    }

    protected static function defaultItems(string $menu): array
    {
        if ($menu === 'topbar') {
            return [
                static::newItem('Track Order', route('ecomx-fashion3d.track')),
                static::newItem('About Us', route('ecomx-fashion3d.home')),
                static::newItem('Contact', \App\Support\ContactInfo::telHref() ?? '#'),
            ];
        }

        if ($menu === 'main-nav') {
            $cat = fn (string $slug) => route('ecomx-fashion3d.category', $slug);

            return [
                static::newItem('Shop', route('ecomx-fashion3d.shop')),
                static::newItem('Pants', $cat('pants'), children: [
                    static::newItem('Cargo', $cat('cargo')),
                    static::newItem('Joggers', $cat('joggers')),
                ]),
                static::newItem('T-Shirts', $cat('t-shirts'), children: [
                    static::newItem('Dropshoulder', $cat('dropshoulder')),
                    static::newItem('Regular Fit', $cat('regular-fit')),
                ]),
                static::newItem('Flash Sale', route('ecomx-fashion3d.shop', ['offer' => ['flash_sale']])),
            ];
        }

        if ($menu === 'footer-shop') {
            return [
                static::newItem('New In', route('ecomx-fashion3d.shop')),
                static::newItem('Women', route('ecomx-fashion3d.category')),
                static::newItem('Men', route('ecomx-fashion3d.category')),
                static::newItem('Accessories', route('ecomx-fashion3d.shop')),
            ];
        }

        if ($menu === 'footer-about') {
            return [
                static::newItem('Our Story', route('ecomx-fashion3d.home')),
                static::newItem('Ateliers', route('ecomx-fashion3d.home')),
                static::newItem('Sustainability', route('ecomx-fashion3d.home')),
                static::newItem('Reviews', route('ecomx-fashion3d.reviews')),
            ];
        }

        if ($menu === 'footer-help') {
            return [
                static::newItem('Track Order', route('ecomx-fashion3d.track')),
                static::newItem('Size Guide', route('ecomx-fashion3d.home')),
                static::newItem('Care Guide', route('ecomx-fashion3d.home')),
                static::newItem('Contact', route('ecomx-fashion3d.home')),
            ];
        }

        return [];
    }

    public static function newItem(string $label, string $url = '', ?string $icon = null, bool $newTab = false, ?int $imageId = null, array $children = []): array
    {
        return [
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'label' => $label,
            'icon' => $icon,
            'image_id' => $imageId,
            'url' => $url,
            'new_tab' => $newTab,
            'children' => $children,
        ];
    }

    /** Ordered items for a menu, falling back to sensible defaults when never saved. */
    public static function items(string $menu): array
    {
        $data = static::read();

        return $data[$menu] ?? static::defaultItems($menu);
    }

    public static function save(string $menu, array $items): void
    {
        $data = static::read();
        $data[$menu] = static::normalize($items);

        static::write($data);
    }

    /**
     * Strips out anything but the known keys, re-keys ids for any new items
     * missing one. Keeps one level of children ($depth 0); a child's own
     * children are dropped.
     */
    protected static function normalize(array $items, int $depth = 0): array
    {
        return array_values(array_map(function (array $item) use ($depth) {
            return [
                'id' => $item['id'] ?? (string) \Illuminate\Support\Str::uuid(),
                'label' => (string) ($item['label'] ?? ''),
                'icon' => ($item['icon'] ?? '') !== '' ? $item['icon'] : null,
                'image_id' => ! empty($item['image_id']) ? (int) $item['image_id'] : null,
                'url' => (string) ($item['url'] ?? ''),
                'new_tab' => (bool) ($item['new_tab'] ?? false),
                'children' => $depth === 0 && is_array($item['children'] ?? null)
                    ? static::normalize($item['children'], 1)
                    : [],
            ];
        }, $items));
    }
}
