<?php

namespace App\Support;

use App\Support\EcomxFashion\ActiveTheme;

/**
 * Reusable pieces kept per theme (Admin > Frontend > Library). Each item has a
 * kind (see KINDS), a type within that kind, a name and a copy of its content,
 * so it can be placed any number of times; placed copies don't follow later
 * edits here. Sections get in by being created in the library, saved from a
 * page, or removed from one. File-backed like the page registries:
 * storage/app/private/themes/{active theme}/library.json.
 *
 * To hold something new, add its kind to KINDS and teach the Library page
 * (Livewire\Admin\Frontend\Components) which types it has and how it's placed.
 */
class ThemeLibrary
{
    public const SECTION = 'section';

    /** kind => label */
    public const KINDS = [
        self::SECTION => 'Section',
    ];

    protected static function path(): string
    {
        return ActiveTheme::storagePath('library.json');
    }

    /** @return array<int, array{id: string, kind: string, type: string, name: string, config: ?array}> Newest first. */
    public static function all(?string $kind = null): array
    {
        $data = file_exists(static::path()) ? json_decode((string) file_get_contents(static::path()), true) : null;

        return array_values(array_filter(
            is_array($data) ? $data : [],
            fn ($item) => $kind === null || $item['kind'] === $kind
        ));
    }

    public static function find(string $id): ?array
    {
        return collect(static::all())->firstWhere('id', $id);
    }

    /**
     * Keeps an item; saving an identical one again doesn't add a second.
     *
     * @return string The item's id.
     */
    public static function save(string $kind, string $type, string $name, ?array $config): string
    {
        $item = ['kind' => $kind, 'type' => $type, 'name' => $name, 'config' => $config];
        $items = static::all();

        foreach ($items as $existing) {
            // Compared as JSON, not ==, which would call the texts '10' and '10.0' equal.
            if (json_encode(array_diff_key($existing, ['id' => true])) === json_encode($item)) {
                return $existing['id'];
            }
        }

        $id = bin2hex(random_bytes(6));
        static::write([['id' => $id] + $item, ...$items]);

        return $id;
    }

    /** @param array{name?: string, config?: ?array} $changes */
    public static function update(string $id, array $changes): void
    {
        static::write(array_map(fn ($i) => $i['id'] === $id ? array_merge($i, $changes) : $i, static::all()));
    }

    public static function delete(string $id): void
    {
        static::write(array_values(array_filter(static::all(), fn ($i) => $i['id'] !== $id)));
    }

    protected static function write(array $items): void
    {
        $path = static::path();

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        $tmp = $path . '.' . uniqid('', true) . '.tmp';
        file_put_contents($tmp, json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        rename($tmp, $path);
    }
}
