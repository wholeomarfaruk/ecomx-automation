<?php

namespace App\Support;

use App\Models\Category;
use App\Support\EcomxFashion\ActiveTheme;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use Illuminate\Support\Facades\Route;

/**
 * Storefront menu items that point at a page or category instead of a typed
 * URL. The item stores the reference ('link_type' + 'link_id') and its URL is
 * worked out each time the menu is read, so changing a category's slug never
 * breaks a menu. 'url' keeps the last known address as a fallback (e.g. once
 * the category is deleted). Shared by every theme's MenuRegistry.
 *
 * All paths are root-relative: "/category/saree", no domain.
 */
class MenuLink
{
    public const TYPES = ['custom', 'page', 'category'];

    /** @return array<string, array{label: string, url: string}> the active theme's linkable pages */
    public static function pages(): array
    {
        $pages = [];

        foreach (config(ActiveTheme::slug() . '.pages', []) as $key => $page) {
            // These two need a slug to be useful; categories have their own link type.
            if (in_array($key, ['category', 'product'], true)) {
                continue;
            }

            if ($url = static::path($page['route'])) {
                $pages[$key] = ['label' => $page['label'], 'url' => $url];
            }
        }

        return $pages;
    }

    public static function categoryPath(string $slug): string
    {
        return static::path('category', ['slug' => $slug]) ?? '/category/' . rawurlencode($slug);
    }

    /** Reference keys to store on a menu item; none for a typed URL. */
    public static function attributes(array $item): array
    {
        $type = $item['link_type'] ?? 'custom';
        $id = (string) ($item['link_id'] ?? '');

        return in_array($type, ['page', 'category'], true) && $id !== ''
            ? ['link_type' => $type, 'link_id' => $id]
            : [];
    }

    /** Fills in the current URL of every page/category item, children included. */
    public static function resolve(array $items): array
    {
        $all = collect($items)->concat(collect($items)->pluck('children')->filter()->flatten(1));
        $categoryIds = $all->where('link_type', 'category')->pluck('link_id')->unique();

        $urls = [
            'category' => $categoryIds->isEmpty() ? [] : Category::whereKey($categoryIds->all())->pluck('slug', 'id')
                ->map(fn (string $slug) => static::categoryPath($slug))->all(),
            'page' => $all->contains('link_type', 'page') ? array_map(fn (array $p) => $p['url'], static::pages()) : [],
        ];

        $apply = function (array $item) use (&$apply, $urls) {
            $item['url'] = $urls[$item['link_type'] ?? ''][$item['link_id'] ?? ''] ?? $item['url'] ?? '';

            if (! empty($item['children'])) {
                $item['children'] = array_map($apply, $item['children']);
            }

            return $item;
        };

        return array_map($apply, $items);
    }

    protected static function path(string $route, array $parameters = []): ?string
    {
        $name = ActiveTheme::slug() . '.' . $route;

        try {
            return Route::has($name) ? route($name, $parameters, false) : null;
        } catch (UrlGenerationException) {
            return null; // needs a parameter (e.g. one order's page) — not linkable
        }
    }
}
