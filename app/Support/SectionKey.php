<?php

namespace App\Support;

/**
 * A page can hold several copies of one section type. The original keeps its
 * config key ('product-grid'); every added copy is '{type}--{n}'
 * ('product-grid--2') with its own saved content, order and on/off state.
 */
class SectionKey
{
    /** The section type a key belongs to: 'product-grid--2' → 'product-grid'. */
    public static function type(string $key): string
    {
        return preg_replace('/--\d+$/', '', $key);
    }

    public static function isCopy(string $key): bool
    {
        return static::type($key) !== $key;
    }

    /** 'product-grid--2' → 'Product Grid (2)'. */
    public static function label(string $key): string
    {
        return ucwords(str_replace('-', ' ', preg_replace('/--(\d+)$/', ' ($1)', $key)));
    }

    /** Name of a section type in a picker: 'category-row-1' → 'Category Row'. */
    public static function typeLabel(string $type): string
    {
        return preg_replace('/ \d+$/', '', static::label(static::type($type)));
    }
}
