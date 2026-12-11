<?php

namespace App\Services\Storefront;

use App\Enums\Product\ProductType;
use App\Models\Combo;
use App\Models\ComboItem;
use App\Models\Product;
use App\Models\ProductAttributeOrder;
use App\Models\ProductComboItem;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;

/**
 * A combo product (product_type = combo) as the storefront sells it: its
 * components (product_combo_items) and, for each one, what the shopper may
 * pick. A component is one of
 *  - 'simple': a product with no variants — always included as is;
 *  - 'fixed':  locked to the variant the admin pinned (allow_variant off);
 *  - 'choose': allow_variant on — the shopper picks the variant by its
 *              attribute values (Color, Size, any other attribute).
 *
 * components() is the picker data for the product page; resolve() is the
 * server-side check of what the browser sent (component id => variant id),
 * so the cart never trusts a pick it didn't validate.
 */
class ComboConfigurator
{
    /** @return Collection<int, ProductComboItem> */
    public function items(Product $combo): Collection
    {
        return $combo->comboItems()
            ->with([
                'product.variants' => fn ($q) => $q->where('status', 'active')->orderBy('sort_order'),
                'product.variants.values.productAttributeValue.attributeValue.attribute',
                'product.variants.values.productAttributeValue.swatchImage',
                'product.variants.media',
                'variant.values.productAttributeValue.attributeValue.attribute',
                'variant.media',
            ])
            ->get()
            ->filter(fn (ProductComboItem $item) => $item->product !== null)
            ->values();
    }

    /**
     * Picker data for every component: name, image, quantity per bundle,
     * mode, and for 'choose' components the attributes (ordered as the
     * admin ordered them) with their values, plus every active variant's
     * attribute map and stock so the page can resolve a pick and grey out
     * sold-out values without a server round trip.
     */
    public function components(Product $combo): array
    {
        $items = $this->items($combo);

        $attributeOrder = ProductAttributeOrder::query()
            ->whereIn('product_id', $items->pluck('product_id'))
            ->pluck('sort_order', 'product_attribute_id');

        return $items->map(function (ProductComboItem $item) use ($attributeOrder) {
            $product = $item->product;
            $mode = $this->mode($item);
            $fixed = $mode === 'fixed' ? $item->variant : null;

            $component = [
                'id' => $item->id,
                'name' => $product->name,
                'url' => $product->url,
                'image' => $fixed?->display_image ?? $product->featured_image,
                'qty' => (float) $item->quantity,
                // What this component costs bought on its own (all of its
                // quantity) — the page adds these up for "worth ৳X".
                'worth' => round($product->regularPrice($fixed) * (float) $item->quantity, 2),
                'mode' => $mode,
                'fixedLabel' => $fixed ? implode(' / ', $fixed->options_map) : null,
                'attributes' => [],
                'variants' => [],
            ];

            if ($mode !== 'choose') {
                return $component;
            }

            $attributes = [];

            foreach ($product->variants as $variant) {
                $options = [];

                foreach ($variant->values as $variantValue) {
                    $pav = $variantValue->productAttributeValue;
                    $av = $pav?->attributeValue;
                    $attrName = $av?->attribute?->name;

                    if (! $attrName || ! $av->value) {
                        continue;
                    }

                    $options[$attrName] = $av->value;

                    $attributes[$attrName] ??= [
                        'name' => $attrName,
                        'swatch' => in_array(strtolower($attrName), ['color', 'colour'], true),
                        'sort' => (int) ($attributeOrder[$pav->product_attribute_id] ?? 999),
                        'values' => [],
                    ];

                    if (! isset($attributes[$attrName]['values'][$av->value])) {
                        $attributes[$attrName]['values'][$av->value] = [
                            'value' => $av->value,
                            'hex' => $av->swatch_type === 'color' ? $av->swatch_value : null,
                            'image' => $pav->swatch_image_url
                                ?? ($av->swatch_type === 'image' && $av->swatch_value ? file_path($av->swatch_value) : null),
                            'sort' => (int) $pav->sort_order,
                        ];

                        if ($av->swatch_type === 'color' || $pav->swatch_image_id) {
                            $attributes[$attrName]['swatch'] = true;
                        }
                    }
                }

                if ($options === []) {
                    continue;
                }

                $component['variants'][] = [
                    'id' => $variant->id,
                    'options' => $options,
                    'stock' => (float) $variant->stock_quantity,
                    'image' => $variant->display_image,
                ];
            }

            $component['attributes'] = collect($attributes)
                ->sortBy('sort')
                ->map(function (array $attribute) {
                    $attribute['values'] = collect($attribute['values'])->sortBy('sort')->values()->all();

                    return $attribute;
                })
                ->values()
                ->all();

            return $component;
        })->all();
    }

    /**
     * Turns the browser's picks (combo item id => variant id) into the
     * components to put in the bundle. Returns ['lines' => [...]] on
     * success, ['missing' => true] when a 'choose' component has no pick,
     * or ['error' => message] when a pick is invalid or sold out. Stock is
     * checked for $bundles bundles.
     *
     * @param  array<int|string, int|string|null>  $picks
     */
    public function resolve(Product $combo, array $picks, float $bundles = 1): array
    {
        $items = $this->items($combo);

        if ($items->isEmpty()) {
            return ['error' => 'This combo has no items yet.'];
        }

        $lines = [];

        foreach ($items as $item) {
            $product = $item->product;
            $mode = $this->mode($item);
            $variant = null;

            $needed = (float) $item->quantity * $bundles;

            if ($mode === 'fixed') {
                $variant = $item->variant;
            } elseif ($mode === 'simple' && $product->variants->isNotEmpty()) {
                // A variable product with nothing to pick by (or no variant
                // pinned): ship its first variant in stock, like a product
                // card's add-to-cart does — never a variant-less line.
                $variant = $product->variants->first(fn (ProductVariant $v) => (float) $v->stock_quantity >= $needed)
                    ?? $product->variants->first();
            } elseif ($mode === 'choose') {
                $pickedId = (int) ($picks[$item->id] ?? 0);

                if (! $pickedId) {
                    return ['missing' => true];
                }

                $variant = $product->variants->firstWhere('id', $pickedId);

                if (! $variant) {
                    return ['error' => "The selected option for {$product->name} is not available."];
                }
            }

            $limit = $variant ? (float) $variant->stock_quantity : $product->ownStockLimit();

            if (($variant && $variant->status !== 'active') || ($limit !== null && $needed > $limit)) {
                $label = $variant ? $product->name . ' (' . implode(' / ', $variant->options_map) . ')' : $product->name;

                return ['error' => "{$label} is out of stock."];
            }

            $lines[] = [
                'item' => $item,
                'product' => $product,
                'variant' => $variant,
                'quantity' => (float) $item->quantity,
            ];
        }

        return ['lines' => $lines];
    }

    /**
     * Whether every component line ($lines from resolve(), or a saved
     * Combo's via comboLines()) has stock for $bundles bundles.
     */
    public function hasStock(array $lines, float $bundles): bool
    {
        foreach ($lines as $line) {
            $limit = $line['variant']
                ? (float) $line['variant']->stock_quantity
                : $line['product']?->ownStockLimit();

            if ($limit !== null && (float) $line['quantity'] * $bundles > $limit) {
                return false;
            }
        }

        return true;
    }

    /** A saved Combo's components in resolve()'s line shape. */
    public function comboLines(Combo $combo): array
    {
        $combo->loadMissing('items.product', 'items.variant');

        return $combo->items
            ->map(fn (ComboItem $item) => [
                'item' => $item,
                'product' => $item->product,
                'variant' => $item->variant,
                'quantity' => (float) $item->quantity,
            ])
            ->all();
    }

    /**
     * Identifies a set of resolved picks, so adding the same combo with the
     * same picks again bumps the existing cart line instead of adding a
     * second one.
     */
    public function signature(array $lines): string
    {
        return collect($lines)
            ->map(fn (array $line) => $line['product']->id . ':' . ($line['variant']?->id ?? 0))
            ->sort()
            ->implode(',');
    }

    /** signature() of a saved Combo's components. */
    public function comboSignature(Combo $combo): string
    {
        return $combo->items
            ->map(fn (ComboItem $item) => $item->product_id . ':' . ($item->variant_id ?? 0))
            ->sort()
            ->implode(',');
    }

    public function mode(ProductComboItem $item): string
    {
        if (! $item->allow_variant && $item->variant) {
            return 'fixed';
        }

        // Something to pick by: an active variant that carries attribute values.
        $pickable = $item->allow_variant
            && $item->product?->product_type === ProductType::VARIABLE
            && $item->product->variants->contains(fn (ProductVariant $v) => $v->values->isNotEmpty());

        return $pickable ? 'choose' : 'simple';
    }

    /** One component line's price snapshot for combo_items.price. */
    public function componentPrice(Product $product, ?ProductVariant $variant): float
    {
        return (float) ($variant?->combo_price ?? $product->combo_price ?? $product->sellingPrice($variant));
    }
}
