<?php

namespace App\Support\EcomxFashion3d;

use App\Models\Setting;
use Illuminate\Support\Str;

/**
 * The store's own name/domain/handle for the ecomx-fashion3d storefront, so
 * no store's brand is hardcoded in the theme: Admin > Site Settings
 * "site_name", falling back to config('ecomx-fashion3d.brand').
 */
class Brand
{
    public static function name(): string
    {
        try {
            $name = trim((string) Setting::get('site_name'));
        } catch (\Throwable $e) {
            $name = '';
        }

        return $name !== '' ? $name : (string) config('ecomx-fashion3d.brand', '3D Fashion');
    }

    /** Host of APP_URL, e.g. "example.com". */
    public static function domain(): string
    {
        return parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';
    }

    /** Site Settings "instagram" as saved: a profile link or a bare handle, '' when unset. */
    private static function instagramSetting(): string
    {
        try {
            return trim((string) Setting::get('instagram'));
        } catch (\Throwable $e) {
            return '';
        }
    }

    /** Instagram profile link — the saved link, or one built from a saved bare handle; null when unset. */
    public static function instagramUrl(): ?string
    {
        $value = static::instagramSetting();

        if ($value === '') {
            return null;
        }

        return preg_match('#^https?://#i', $value)
            ? $value
            : 'https://instagram.com/' . ltrim($value, '@/');
    }

    /** "@handle" — from the saved link/handle, else the site name squashed. */
    public static function instagramHandle(): string
    {
        $value = static::instagramSetting();
        $path = preg_match('#^https?://#i', $value)
            ? trim((string) parse_url($value, PHP_URL_PATH), '/')
            : trim($value, '@/ ');
        $handle = $path !== '' ? Str::before($path, '/') : Str::slug(static::name(), '');

        return '@' . ltrim($handle, '@');
    }

    /** Header wordmark: first word big, the rest spelled out under it (e.g. "3D" / F·A·S·H·I·O·N). */
    public static function wordmark(): array
    {
        $words = preg_split('/\s+/', static::name(), 2);

        return [
            'name' => Str::upper($words[0]),
            'sub' => isset($words[1]) ? mb_str_split(Str::upper(str_replace(' ', '', $words[1]))) : [],
        ];
    }
}
