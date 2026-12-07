{{--
    Thin re-export: the actual icon set now lives in App\Support\IconLibrary,
    rendered by the shared resources/views/components/icon.blade.php. Kept
    here so this theme's existing <x-fashion3d::icon name="..."> call sites (see
    e.g. partials/header.blade.php, livewire/cart-manager.blade.php) don't
    need to change — see that file for the prop list. Must call the shared
    <x-icon>, never <x-fashion3d::icon> (that would render itself forever).
--}}
@props(['name', 'size' => 18])
<x-icon :name="$name" :size="$size" {{ $attributes }} />
