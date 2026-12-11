<?php

namespace App\Livewire\EcomxAnyniche;

use App\Enums\Product\ProductType;
use App\Marketing\Catalog\CatalogItemId;
use App\Marketing\Events\AddToCart as AddToCartEvent;
use App\Marketing\Services\MarketingEventService;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Combo;
use App\Models\Device;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\OfferService;
use App\Services\Storefront\ComboConfigurator;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * ecomx-anyniche's own copy of App\Livewire\Website\CartManager — kept
 * separate so the legacy theme's cart is never touched. Adds
 * product_variant_id support (size/color) on top of the original, which
 * the legacy cart never tracked. Renders its own drawer view directly
 * (livewire.ecomx-anyniche.cart-manager, reusing the theme's existing
 * .cart-drawer/.cart-item CSS classes — same pattern as WishlistDrawer),
 * driven by wire:click — no Alpine store cart array.
 */
class CartManager extends Component
{
    /** What the drawer renders per line — combo lines also list their picked components. */
    private const ITEM_RELATIONS = [
        'items.product',
        'items.variant.values.productAttributeValue.attributeValue.attribute',
        'items.variant.media',
        'items.combo.items.product',
        'items.combo.items.variant.values.productAttributeValue.attributeValue.attribute',
    ];

    public $cart;

    public function mount()
    {
        $this->cart = $this->getCart();
        $this->cart->load(self::ITEM_RELATIONS);
        $this->refreshBadge();
    }

    public function getCart()
    {
        $device = request()->attributes->get('device');

        return Cart::firstOrCreate(
            [
                'customer_id' => null,
                'device_id' => $device?->id,
                // A converted cart belongs to its order; the next add starts a new one.
                'status' => 'active',
            ],
            []
        );
    }

    /**
     * $checkout = true is the product page "Buy now": same add (and AddToCart
     * tracking), then straight to checkout instead of opening the drawer.
     * Any failure above returns early with a toast, so no redirect happens.
     * Returns whether the item was added — the product page awaits it
     * (cartAction in app.js) to end its "Adding…" state.
     */
    #[On('add-to-cart')]
    public function addToCart($productId, $variantId = null, $qty = 1, $checkout = false, $comboPicks = null)
    {
        $product = Product::find($productId);

        if (! $product) {
            $this->dispatch('notify', type: 'error', message: 'Product not found.');
            return false;
        }

        if ($product->stock_status === 'out_of_stock') {
            $this->dispatch('notify', type: 'error', message: 'This product is out of stock.');
            return false;
        }

        if ($product->product_type === ProductType::COMBO) {
            return $this->addComboToCart($product, is_array($comboPicks) ? $comboPicks : [], max(1, (int) $qty), (bool) $checkout);
        }

        $variant = null;
        if ($variantId) {
            $variant = ProductVariant::where('id', $variantId)->where('product_id', $productId)->first();

            if (! $variant) {
                $this->dispatch('notify', type: 'error', message: 'Selected variant is not available.');
                return false;
            }

            if ($variant->status !== 'active' || $variant->stock_quantity <= 0) {
                $this->dispatch('notify', type: 'error', message: 'This variant is out of stock.');
                return false;
            }
        } else {
            // No variant explicitly chosen (e.g. product/flash-sale card
            // "Add to Cart" has no size/color picker) — fall back to the
            // first in-stock variant (by display order) so items with real
            // variants are never added to the cart variant-less.
            $variant = ProductVariant::where('product_id', $productId)
                ->where('status', 'active')
                ->where('stock_quantity', '>', 0)
                ->orderBy('sort_order')
                ->first();

            // A variable product is only ever sold as one of its variants —
            // with none in stock there is nothing to add (and a variant-less
            // line would match no catalog item and no stock).
            if (! $variant && $product->product_type === ProductType::VARIABLE) {
                $this->dispatch('notify', type: 'error', message: 'This product is out of stock.');
                return false;
            }
        }

        $variantId = $variant?->id;

        $qty = max(1, (int) $qty);
        $cart = $this->getCart();
        $stockLimit = $variant ? $variant->stock_quantity : $product->ownStockLimit();
        // Pre-offer selling price (Product::sellingPrice()); offers are
        // applied on top at checkout by OfferService, never baked in here.
        $price = $product->sellingPrice($variant);

        $item = CartItem::where('cart_id', $cart->id)
            ->where('product_id', $productId)
            ->where('variant_id', $variantId)
            ->first();

        if ($item) {
            if ($stockLimit !== null && $item->quantity + $qty > $stockLimit) {
                $this->dispatch('notify', type: 'error', message: 'No more stock available for this product.');
                return false;
            }
            $item->quantity += $qty;
            $item->save();
        } else {
            if ($stockLimit !== null && $qty > $stockLimit) {
                $this->dispatch('notify', type: 'error', message: 'No more stock available for this product.');
                return false;
            }
            $item = CartItem::create([
                'cart_id' => $cart->id,
                'product_id' => $productId,
                'variant_id' => $variantId,
                'quantity' => $qty,
                'price' => $price,
            ]);
        }

        $this->updateCartTotals($cart);

        $this->recordAddToCart($product, $item, $qty);

        if ($checkout) {
            $this->redirectRoute('ecomx-anyniche.checkout');
            return true;
        }

        $this->refreshBadgeAndOpenDrawer();

        $this->dispatch('notify', type: 'success', message: 'Added to cart successfully.');

        return true;
    }

    /**
     * A combo product goes in the cart as one line (the bundle, at the combo
     * product's own price) linked to a Combo holding the components the
     * shopper got — the picked variant for each "customer chooses"
     * component, the pinned one otherwise. That Combo travels to the order
     * line (Checkout copies combo_id), where the admin order view lists it.
     * The same combo with the same picks bumps the existing line instead.
     * Card "Add to cart" sends no picks: a combo that needs some opens its
     * product page instead.
     */
    private function addComboToCart(Product $product, array $picks, int $qty, bool $checkout): bool
    {
        $configurator = app(ComboConfigurator::class);
        $cart = $this->getCart();

        $resolved = $configurator->resolve($product, $picks);

        if (isset($resolved['missing'])) {
            if ($picks === []) {
                $this->redirect($product->url ?? route('ecomx-anyniche.home'));
            } else {
                $this->dispatch('notify', type: 'error', message: 'Please choose the options for every item in this combo.');
            }

            return false;
        }

        if (isset($resolved['error'])) {
            $this->dispatch('notify', type: 'error', message: $resolved['error']);
            return false;
        }

        $signature = $configurator->signature($resolved['lines']);

        $item = CartItem::with('combo.items')
            ->where('cart_id', $cart->id)
            ->where('product_id', $product->id)
            ->whereNotNull('combo_id')
            ->get()
            ->first(fn (CartItem $line) => $line->combo && $configurator->comboSignature($line->combo) === $signature);

        // Stock for every bundle of this pick in the cart, not just this click's.
        $bundles = ($item ? (float) $item->quantity : 0) + $qty;

        if (! $configurator->hasStock($resolved['lines'], $bundles)) {
            $this->dispatch('notify', type: 'error', message: 'No more stock available for this combo.');
            return false;
        }

        $price = $product->sellingPrice();

        if ($item) {
            $item->quantity += $qty;
            $item->save();
        } else {
            $device = request()->attributes->get('device');

            $item = DB::transaction(function () use ($configurator, $resolved, $product, $cart, $device, $qty, $price) {
                $combo = Combo::create([
                    'device_id' => $device?->id,
                    'name' => $product->name,
                    'quantity' => 1,
                    'price' => $price,
                ]);

                foreach ($resolved['lines'] as $line) {
                    $combo->items()->create([
                        'product_id' => $line['product']->id,
                        'variant_id' => $line['variant']?->id,
                        'quantity' => $line['quantity'],
                        'price' => $configurator->componentPrice($line['product'], $line['variant']),
                    ]);
                }

                return CartItem::create([
                    'cart_id' => $cart->id,
                    'product_id' => $product->id,
                    'variant_id' => null,
                    'combo_id' => $combo->id,
                    'quantity' => $qty,
                    'price' => $price,
                ]);
            });
        }

        $this->updateCartTotals($cart);

        $this->recordAddToCart($product, $item, $qty);

        if ($checkout) {
            $this->redirectRoute('ecomx-anyniche.checkout');
            return true;
        }

        $this->refreshBadgeAndOpenDrawer();

        $this->dispatch('notify', type: 'success', message: 'Added to cart successfully.');

        return true;
    }

    /**
     * Whether one more bundle of a combo line still fits the stock of every
     * component it holds (each component's quantity per bundle × bundles).
     */
    private function comboHasStockFor(CartItem $item, float $bundles): bool
    {
        $configurator = app(ComboConfigurator::class);

        return ! $item->combo || $configurator->hasStock($configurator->comboLines($item->combo), $bundles);
    }

    /**
     * A removed cart line's own Combo goes with it — it was made for that
     * line only. Never one an order line points to (a converted cart's line
     * shares its Combo with the order).
     */
    private function deleteLine(CartItem $item): void
    {
        $comboId = $item->combo_id;

        $item->delete();

        if ($comboId) {
            $this->deleteUnorderedCombos([$comboId]);
        }
    }

    private function deleteUnorderedCombos(array $comboIds): void
    {
        Combo::whereIn('id', $comboIds)
            ->whereNotIn('id', OrderItem::whereNotNull('combo_id')->whereIn('combo_id', $comboIds)->select('combo_id'))
            ->delete();
    }

    /**
     * $addedQty is what THIS click added — re-adding the same product/variant
     * bumps the existing cart line's quantity, and reporting the line's new
     * total would count earlier adds again.
     */
    private function recordAddToCart(Product $product, CartItem $item, int $addedQty): void
    {
        /** @var Device|null $device */
        $device = request()->attributes->get('device');

        if (! $device) {
            return;
        }

        // The unit price the shopper saw when adding (sale price + per-unit
        // offers) — the same figure the product page and the catalog feed
        // show, so Meta sees one price per item.
        $unitPrice = $product->unitPricing($item->variant)['discounted'];

        $event = AddToCartEvent::create(
            contentId: CatalogItemId::line($product, $item->product_id, $item->variant_id),
            contentName: $product->name,
            quantity: $addedQty,
            value: round($addedQty * $unitPrice, 2),
            currency: 'BDT',
        );

        $result = app(MarketingEventService::class)->recordForCurrentRequest(
            event: $event,
            device: $device,
            customer: auth()->check() ? auth()->user()->customer : null,
        );

        // Mid-request Livewire action (AJAX, not a full page load) — the
        // pending-events blade component only fires on a fresh render, so
        // the payload is pushed via a browser event instead (see
        // Livewire.on('marketing-event', ...) in app.js).
        $this->dispatch('marketing-event', payload: $result['browserPayload']);
    }

    /**
     * After an order is placed the old cart is converted (it stays with the
     * order for cart → order reporting), but this component still holds it.
     * Switch to the device's new, empty active cart so the drawer and badge
     * don't keep showing the ordered items.
     */
    #[On('cart-converted')]
    public function startNewCart()
    {
        $this->cart = $this->getCart();
        $this->cart->load(self::ITEM_RELATIONS);
        $this->refreshBadge();
    }

    #[On('cart-clear')]
    public function clearCart()
    {
        $comboIds = $this->cart->items()->whereNotNull('combo_id')->pluck('combo_id');
        $this->cart->items()->delete();
        $this->deleteUnorderedCombos($comboIds->all());
        $this->updateCartTotals($this->cart);
        $this->refreshBadge();
    }

    #[On('cart-remove-item')]
    public function removeItem($rowId)
    {
        $cartItem = CartItem::find($rowId);

        if (! $cartItem) {
            $this->dispatch('notify', type: 'error', message: 'Cart item not found.');
            return;
        }

        $this->deleteLine($cartItem);
        $this->updateCartTotals($this->cart);
        $this->refreshBadge();
    }

    #[On('cart-increase-qty')]
    public function increaseQty($itemId)
    {
        $item = CartItem::findOrFail($itemId);

        if ($item->combo_id) {
            if (! $this->comboHasStockFor($item, (float) $item->quantity + 1)) {
                $this->dispatch('notify', type: 'error', message: 'No more stock available for this combo.');
                return;
            }

            $stockLimit = null;
        } else {
            $stockLimit = $item->variant_id
                ? $item->variant?->stock_quantity
                : $item->product?->ownStockLimit();
        }

        if ($stockLimit !== null && $item->quantity + 1 > $stockLimit) {
            $this->dispatch('notify', type: 'error', message: 'No more stock available for this product.');
            return;
        }

        $item->quantity += 1;
        $item->save();

        $this->updateCartTotals($item->cart);
        $this->refreshBadge();
    }

    #[On('cart-decrease-qty')]
    public function decreaseQty($itemId)
    {
        $item = CartItem::findOrFail($itemId);

        if ($item->quantity > 1) {
            $item->quantity -= 1;
            $item->save();
        } else {
            $this->deleteLine($item);
        }

        $this->updateCartTotals($item->cart ?? $this->cart);
        $this->refreshBadge();
    }

    /**
     * Applies a variant and/or quantity change from the pencil-icon "edit
     * item" modal (App\Livewire\EcomxAnyniche\EditCartItemVariant). If the
     * chosen variant matches another existing line for the same product
     * (e.g. user switches back to a variant already in the cart), merges
     * into that line instead of leaving two rows for the same variant —
     * same dedup rule addToCart() uses.
     */
    #[On('cart-update-item')]
    public function updateItem($cartItemId, $variantId, $qty)
    {
        $item = CartItem::find($cartItemId);

        if (! $item) {
            $this->dispatch('notify', type: 'error', message: 'Cart item not found.');
            return;
        }

        $product = $item->product;
        if (! $product) {
            $this->dispatch('notify', type: 'error', message: 'Product not found.');
            return;
        }

        $variant = null;
        if ($variantId) {
            $variant = ProductVariant::where('id', $variantId)->where('product_id', $item->product_id)->first();

            if (! $variant) {
                $this->dispatch('notify', type: 'error', message: 'Selected variant is not available.');
                return;
            }

            if ($variant->status !== 'active' || $variant->stock_quantity <= 0) {
                $this->dispatch('notify', type: 'error', message: 'This variant is out of stock.');
                return;
            }
        }

        $qty = max(1, (int) $qty);
        $stockLimit = $variant ? $variant->stock_quantity : $product->ownStockLimit();

        if ($stockLimit !== null && $qty > $stockLimit) {
            $this->dispatch('notify', type: 'error', message: 'No more stock available for this product.');
            return;
        }

        // Pre-offer selling price (Product::sellingPrice()); offers are
        // applied on top at checkout by OfferService, never baked in here.
        $price = $product->sellingPrice($variant);

        $duplicate = CartItem::where('cart_id', $item->cart_id)
            ->where('product_id', $item->product_id)
            ->where('variant_id', $variantId)
            ->where('id', '!=', $item->id)
            ->first();

        if ($duplicate) {
            $duplicate->quantity += $qty;
            $duplicate->save();
            $item->delete();
        } else {
            $item->variant_id = $variantId;
            $item->quantity = $qty;
            $item->price = $price;
            $item->save();
        }

        $this->updateCartTotals($item->cart ?? $this->cart);
        $this->refreshBadge();
        $this->dispatch('notify', type: 'success', message: 'Cart item updated.');
    }

    private function updateCartTotals($cart)
    {
        $cart->load('items.product', 'items.variant.values.productAttributeValue.attributeValue.attribute');

        $subtotal = $cart->items->sum(fn ($item) => $item->quantity * $item->price);

        $cart->update(['subtotal' => $subtotal]);

        $this->cart = $cart->fresh(self::ITEM_RELATIONS);
    }

    /**
     * Refreshes the header badge count only — used by every mutation that
     * happens while the drawer may already be open (remove/increase/decrease/
     * clear). This component re-renders its own line items on every
     * wire:click already; this event is solely for the header badge, which
     * lives outside this component's DOM subtree.
     */
    private function refreshBadge(): void
    {
        $itemCount = (int) $this->cart->items->sum('quantity');
        setcookie('_cart_count', $itemCount, time() + (86400 * 30), '/');

        $this->dispatch('cart-updated', cartcount: $itemCount);
    }

    /**
     * Same badge refresh, plus opens the drawer — only ever called from
     * addToCart(), which is the one mutation meant to slide the drawer in.
     */
    private function refreshBadgeAndOpenDrawer(): void
    {
        $itemCount = (int) $this->cart->items->sum('quantity');
        setcookie('_cart_count', $itemCount, time() + (86400 * 30), '/');

        $this->dispatch('cart-updated', cartcount: $itemCount);
        $this->dispatch('cart-open');
    }

    public function render()
    {
        // Offers whose conditions need checkout inputs (payment/delivery
        // method, free delivery) only show up at checkout.
        return view('livewire.ecomx-anyniche.cart-manager', [
            'offers' => app(OfferService::class)->evaluate($this->cart, [
                'customer' => auth()->check() ? auth()->user()->customer : null,
            ]),
        ]);
    }
}
