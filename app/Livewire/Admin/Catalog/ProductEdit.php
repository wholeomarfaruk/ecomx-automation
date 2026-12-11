<?php

namespace App\Livewire\Admin\Catalog;

use App\Livewire\Traits\WithMediaPicker;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\Supplier;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;

class ProductEdit extends Component
{
    use WithMediaPicker;

    public int $productId;
    public string $activeTab = 'general';

    // General
    public string $name              = '';
    public string $slug              = '';
    public string $code              = '';
    public string $shortDescription  = '';
    public string $description       = '';
    public string $sizeGuide         = '';
    public string $brandId           = '';
    public array  $categoryIds       = [];
    public string $status            = 'draft';
    public bool   $featured          = false;
    public string $stockStatus       = 'in_stock';
    public string $stockQuantity     = '0';
    public string $productType       = 'simple';
    public bool   $comboAllowed      = false;
    public bool   $giftAllowed       = false;

    // Combo
    /** @var array<int, array{product_id: string, variant_id: string, allow_variant: bool, product_label: string, quantity: string}> */
    public array $comboItems = [];
    /** The Combo tab's "add a product" picker (x-searchable-select) — picking adds it, then it resets. */
    public string $comboPickProductId = '';

    // Gift
    /** @var array<int, array{gift_product_id: string, product_label: string, quantity: string}> */
    public array $giftItems = [];
    public string $giftProductSearch = '';

    // Pricing
    public string $price          = '';
    public string $salePrice      = '';
    public string $purchasePrice  = '';
    public string $comboPrice     = '';

    // Media
    public $featuredImageId = null;
    public array $imageIds  = [];
    public array $videoIds  = [];

    // Shipping
    public string $weight = '';
    public string $length = '';
    public string $width  = '';
    public string $height = '';

    // SEO
    // Supplier (all optional, admin-only)
    public string $supplierId          = '';
    public string $supplierProductName = '';
    public $supplierImageId            = null;
    public string $supplierLink        = '';

    public $metaImageId          = null;
    public string $metaTitle       = '';
    public string $metaDescription = '';
    public string $metaKeywords    = '';

    public function mount(int $id): void
    {
        $product = Product::with('categories', 'comboItems.product', 'comboItems.variant', 'gifts.giftProduct')->findOrFail($id);

        $this->productId          = $product->id;
        $this->name                = $product->name;
        $this->slug                = $product->slug;
        $this->code                = $product->code;
        $this->shortDescription    = $product->short_description ?? '';
        $this->description         = $product->description ?? '';
        $this->sizeGuide           = $product->size_guide ?? '';
        $this->brandId             = (string) ($product->brand_id ?? '');
        $this->categoryIds         = $product->categories->pluck('id')->map(fn($id) => (string) $id)->all();
        $this->status               = $product->status;
        $this->featured            = $product->featured;
        $this->stockStatus         = $product->stock_status;
        $this->stockQuantity       = (string) (float) $product->stock_quantity;
        $this->productType         = $product->product_type->value;
        $this->comboAllowed        = $product->combo_allowed;
        $this->giftAllowed         = $product->gift_allowed;

        $this->comboItems = $product->comboItems->map(fn ($item) => [
            'product_id'    => (string) $item->product_id,
            'variant_id'    => $item->variant_id ? (string) $item->variant_id : '',
            'allow_variant' => $item->allow_variant,
            'product_label' => $item->product->name . ($item->variant ? " ({$item->variant->sku})" : ''),
            'quantity'      => (string) $item->quantity,
        ])->all();

        $this->giftItems = $product->gifts->map(fn ($item) => [
            'gift_product_id' => (string) $item->gift_product_id,
            'product_label'   => $item->giftProduct->name,
            'quantity'        => (string) $item->quantity,
        ])->all();

        $this->price           = $product->price !== null ? (string) $product->price : '';
        $this->salePrice       = $product->sale_price !== null ? (string) $product->sale_price : '';
        $this->purchasePrice   = $product->purchase_price !== null ? (string) $product->purchase_price : '';
        $this->comboPrice      = $product->combo_price !== null ? (string) $product->combo_price : '';

        $this->featuredImageId = $product->featured_image_id;
        $this->imageIds         = $product->image_ids ?? [];
        $this->videoIds         = $product->video_ids ?? [];

        $this->weight = $product->weight !== null ? (string) $product->weight : '';
        $this->length = $product->length !== null ? (string) $product->length : '';
        $this->width  = $product->width !== null ? (string) $product->width : '';
        $this->height = $product->height !== null ? (string) $product->height : '';

        $this->supplierId          = (string) ($product->supplier_id ?? '');
        $this->supplierProductName = (string) ($product->supplier_product_name ?? '');
        $this->supplierImageId     = $product->supplier_image_id;
        $this->supplierLink        = (string) ($product->supplier_link ?? '');

        $this->metaImageId     = $product->meta_image_id;
        $this->metaTitle       = $product->meta_title ?? '';
        $this->metaDescription = $product->meta_description ?? '';
        $this->metaKeywords    = $product->meta_keywords ?? '';
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    /**
     * The Stocks tab changed stock outside this form — pull the
     * fresh stock_quantity/stock_status back in so "Save Changes" doesn't
     * write this form's stale copies over the adjustment.
     */
    #[On('product-stock-updated')]
    public function refreshStock(): void
    {
        $product = Product::findOrFail($this->productId);

        $this->stockQuantity = (string) (float) $product->stock_quantity;
        $this->stockStatus   = $product->stock_status;
    }

    protected function rules(): array
    {
        return [
            'name'              => 'required|string|max:150',
            'slug'              => 'required|string|max:170|unique:products,slug,' . $this->productId,
            'code'              => 'required|string|max:100|unique:products,code,' . $this->productId,
            'shortDescription'  => 'nullable|string',
            'description'       => 'nullable|string',
            'sizeGuide'         => 'nullable|string',
            'brandId'           => 'nullable|integer|exists:brands,id',
            'categoryIds.*'     => 'integer|exists:categories,id',
            'status'            => 'required|in:draft,active,inactive,archived',
            'stockStatus'       => 'required|in:in_stock,out_of_stock,low_stock,backorder',
            'stockQuantity'     => 'required|numeric|min:0',
            'productType'       => 'required|in:simple,variable,combo',
            'comboAllowed'      => 'boolean',
            'giftAllowed'       => 'boolean',

            'comboItems'                    => 'required_if:productType,combo|array',
            'comboItems.*.product_id'       => 'required|integer|exists:products,id',
            'comboItems.*.variant_id'       => 'nullable|integer|exists:product_variants,id',
            'comboItems.*.allow_variant'    => 'boolean',
            'comboItems.*.quantity'         => 'required|numeric|min:0.001',

            'giftItems'                     => 'required_if:giftAllowed,true|array',
            'giftItems.*.gift_product_id'   => 'required|integer|exists:products,id',
            'giftItems.*.quantity'          => 'required|numeric|min:0.001',

            'price'             => 'nullable|numeric|min:0',
            'salePrice'         => 'nullable|numeric|min:0',
            'purchasePrice'     => 'nullable|numeric|min:0',
            'comboPrice'        => 'nullable|numeric|min:0',

            'weight' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'width'  => 'nullable|numeric|min:0',
            'height' => 'nullable|numeric|min:0',

            'supplierId'          => 'nullable|integer|exists:suppliers,id',
            'supplierProductName' => 'nullable|string|max:255',
            'supplierImageId'     => 'nullable|integer|exists:files,id',
            'supplierLink'        => 'nullable|url|max:1000',

            'metaTitle'       => 'nullable|string|max:255',
            'metaDescription' => 'nullable|string',
            'metaKeywords'    => 'nullable|string',
        ];
    }

    public function updatedProductType(string $value): void
    {
        if ($value === 'combo') {
            $this->comboAllowed  = false;
            $this->comboPrice    = '';
            $this->purchasePrice = '';
            if ($this->activeTab === 'stocks') {
                $this->activeTab = 'general';
            }
        } elseif ($this->activeTab === 'combo') {
            $this->activeTab = 'general';
        }

        if ($value !== 'variable' && $this->activeTab === 'variants') {
            $this->activeTab = 'general';
        }
    }

    public function updatedGiftAllowed(bool $value): void
    {
        if (! $value) {
            $this->giftItems = [];

            if ($this->activeTab === 'gift') {
                $this->activeTab = 'general';
            }
        }
    }

    public function updatedName(string $value): void
    {
        // Keep slug independent once product exists; only suggest if slug is empty.
        if ($this->slug === '') {
            $this->slug = Str::slug($value);
        }
    }

    public function updatedComboPickProductId(string $value): void
    {
        $this->comboPickProductId = '';

        if ($value !== '') {
            $this->addComboItem((int) $value);
        }
    }

    /** Any active product except combos (no combo inside a combo) and this one. */
    public function addComboItem(int $productId): void
    {
        $product = Product::active()
            ->where('product_type', '!=', 'combo')
            ->where('id', '!=', $this->productId)
            ->find($productId);

        if (! $product) {
            return;
        }

        $this->comboItems[] = [
            'product_id'    => (string) $product->id,
            'variant_id'    => '',
            'allow_variant' => false,
            'product_label' => $product->name,
            'quantity'      => '1',
        ];
    }

    public function removeComboItem(int $index): void
    {
        unset($this->comboItems[$index]);
        $this->comboItems = array_values($this->comboItems);
    }

    public function updatedComboItems($value, $key): void
    {
        [$index, $field] = explode('.', $key) + [null, null];

        if ($field === 'allow_variant' && $index !== null && $this->comboItems[$index]['allow_variant']) {
            $this->comboItems[$index]['variant_id'] = '';
        }
    }

    /**
     * Each tab shows only its own fields' errors, so a failed save from
     * another tab looked like nothing happened (e.g. a combo with no
     * components, saved from General). Open the tab with the first error
     * and say what's wrong.
     */
    private function showFirstError(ValidationException $e): void
    {
        $field = (string) array_key_first($e->errors());

        $tab = match (true) {
            str_starts_with($field, 'comboItems') => 'combo',
            str_starts_with($field, 'giftItems') => 'gift',
            str_starts_with($field, 'supplier') => 'supplier',
            str_starts_with($field, 'meta') => 'seo',
            in_array($field, ['price', 'salePrice', 'purchasePrice', 'comboPrice'], true) => 'pricing',
            in_array($field, ['weight', 'length', 'width', 'height'], true) => 'shipping',
            default => 'general',
        };

        $this->activeTab = $tab;
        $this->dispatch('toast', ['type' => 'error', 'message' => $e->validator->errors()->first() ?: 'Please fix the highlighted fields.']);
    }

    protected function messages(): array
    {
        return [
            'comboItems.required_if' => 'Add at least one product to this combo (Combo tab) before saving.',
            'giftItems.required_if' => 'Add at least one gift product (Gift tab), or untick "Offer free gift".',
        ];
    }

    /**
     * Every combo component must say which variant ships: a pinned variant
     * that belongs to that component's own product, or "let customer
     * choose". A variable component with neither would reach orders with no
     * variant at all (no stock to take, nothing to pack).
     */
    private function validateComboVariants(): void
    {
        if ($this->productType !== 'combo') {
            return;
        }

        // Active variants only — the same list the fixed-variant dropdown offers.
        $products = Product::with(['variants' => fn ($q) => $q->where('status', 'active')->select('id', 'product_id')])
            ->whereIn('id', collect($this->comboItems)->pluck('product_id'))
            ->get()
            ->keyBy('id');

        $errors = [];

        foreach ($this->comboItems as $i => $item) {
            $product = $products->get((int) $item['product_id']);
            $variantId = (int) ($item['variant_id'] ?? 0);

            if (! $product) {
                continue;
            }

            if ($variantId && ! $product->variants->contains('id', $variantId)) {
                $errors["comboItems.{$i}.variant_id"] = "That variant isn't one of {$product->name}'s variants.";
            } elseif (! $variantId && empty($item['allow_variant']) && $product->variants->isNotEmpty()) {
                $errors["comboItems.{$i}.variant_id"] = "Pick a fixed variant for {$product->name}, or let the customer choose.";
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    public function addGiftItem(int $productId): void
    {
        $product = Product::active()
            ->where('id', '!=', $this->productId)
            ->find($productId);

        if (! $product) {
            return;
        }

        $this->giftItems[] = [
            'gift_product_id' => (string) $product->id,
            'product_label'   => $product->name,
            'quantity'        => '1',
        ];

        $this->giftProductSearch = '';
    }

    public function removeGiftItem(int $index): void
    {
        unset($this->giftItems[$index]);
        $this->giftItems = array_values($this->giftItems);
    }

    public function removeGalleryImage(int|string $id): void
    {
        $this->imageIds = array_values(array_filter($this->imageIds, fn($i) => $i != $id));
    }

    public function removeVideo(int|string $id): void
    {
        $this->videoIds = array_values(array_filter($this->videoIds, fn($i) => $i != $id));
    }

    public function save(): void
    {
        try {
            $this->validate();
            $this->validateComboVariants();
        } catch (ValidationException $e) {
            $this->showFirstError($e);

            throw $e;
        }

        $product = Product::findOrFail($this->productId);

        $product->update([
            'name'               => $this->name,
            'slug'               => $this->slug,
            'code'               => $this->code,
            'short_description'  => $this->shortDescription ?: null,
            'description'        => $this->description ?: null,
            'size_guide'         => $this->sizeGuide ?: null,
            'brand_id'           => $this->brandId ?: null,
            'status'             => $this->status,
            'featured'           => $this->featured,
            'stock_status'       => $this->stockStatus,
            'product_type'       => $this->productType,
            'combo_allowed'      => $this->comboAllowed,
            'gift_allowed'       => $this->giftAllowed,

            'price'              => $this->price !== '' ? $this->price : null,
            'sale_price'         => $this->salePrice !== '' ? $this->salePrice : null,
            'purchase_price'     => $this->purchasePrice !== '' ? $this->purchasePrice : null,
            'combo_price'        => $this->comboPrice !== '' ? $this->comboPrice : null,

            'featured_image_id'  => $this->featuredImageId ?: null,
            'image_ids'          => ! empty($this->imageIds) ? $this->imageIds : null,
            'video_ids'          => ! empty($this->videoIds) ? $this->videoIds : null,

            'weight' => $this->weight !== '' ? $this->weight : null,
            'length' => $this->length !== '' ? $this->length : null,
            'width'  => $this->width !== '' ? $this->width : null,
            'height' => $this->height !== '' ? $this->height : null,

            'supplier_id'           => $this->supplierId !== '' ? (int) $this->supplierId : null,
            'supplier_product_name' => trim($this->supplierProductName) ?: null,
            'supplier_image_id'     => $this->supplierImageId ?: null,
            'supplier_link'         => trim($this->supplierLink) ?: null,

            'meta_image_id'     => $this->metaImageId ?: null,
            'meta_title'        => $this->metaTitle ?: null,
            'meta_description'  => $this->metaDescription ?: null,
            'meta_keywords'     => $this->metaKeywords ?: null,
        ]);

        // Inventory module is off — a simple product's own stock_quantity is
        // the balance, managed directly (no inventory service or ledger).
        if ($this->productType === 'simple' && ! Setting::get('inventory_enabled', false, 'modules')) {
            $product->update(['stock_quantity' => $this->stockQuantity]);
        }

        $product->categories()->sync($this->categoryIds);

        if ($this->productType !== 'variable') {
            $product->variants()->delete();
            $product->productAttributes()->delete();
        }

        $product->comboItems()->delete();

        if ($this->productType === 'combo') {
            foreach ($this->comboItems as $i => $item) {
                $product->comboItems()->create([
                    'product_id'    => $item['product_id'],
                    'variant_id'    => $item['variant_id'] ?: null,
                    'allow_variant' => $item['allow_variant'] ?? false,
                    'quantity'      => $item['quantity'],
                    'sort_order'    => $i,
                ]);
            }
        }

        $product->gifts()->delete();

        if ($this->giftAllowed) {
            foreach ($this->giftItems as $item) {
                $product->gifts()->create([
                    'gift_product_id' => $item['gift_product_id'],
                    'quantity'        => $item['quantity'],
                ]);
            }
        }

        activity('catalog')
            ->causedBy(auth()->user())
            ->performedOn($product)
            ->event('updated')
            ->log("Product \"{$product->name}\" was updated");

        $this->dispatch('toast', ['type' => 'success', 'message' => 'Product saved successfully']);
    }

    public function render(): mixed
    {
        // Combo tab's product picker — the list only while that tab is open.
        $comboProductOptions = $this->activeTab === 'combo' && $this->productType === 'combo'
            ? Product::active()
                ->where('product_type', '!=', 'combo')
                ->where('id', '!=', $this->productId)
                ->orderBy('name')
                ->get(['id', 'name', 'code'])
                ->mapWithKeys(fn (Product $p) => [(string) $p->id => $p->name . ($p->code ? " — {$p->code}" : '')])
            : collect();

        $comboProductIds = collect($this->comboItems)->pluck('product_id')->filter()->unique();
        $comboVariantOptions = ProductVariant::active()
            ->with('values.productAttributeValue.attributeValue.attribute')
            ->whereIn('product_id', $comboProductIds)
            ->orderBy('sort_order')
            ->get()
            ->groupBy('product_id');

        $giftProductOptions = collect();
        if ($this->giftProductSearch !== '') {
            $giftProductOptions = Product::active()
                ->where('id', '!=', $this->productId)
                ->where('name', 'like', "%{$this->giftProductSearch}%")
                ->limit(10)
                ->get();
        }

        return view('livewire.admin.catalog.product-edit', [
            'brands'               => Brand::orderBy('name')->get(['id', 'name']),
            'categories'           => Category::orderBy('name')->get(['id', 'name', 'parent_id']),
            'comboProductOptions'  => $comboProductOptions,
            'comboVariantOptions'  => $comboVariantOptions,
            'giftProductOptions'   => $giftProductOptions,
            'inventoryEnabled'     => Setting::get('inventory_enabled', false, 'modules'),
            // Supplier tab — the list only while it's open.
            'supplierOptions'      => $this->activeTab === 'supplier'
                ? Supplier::orderBy('name')->get(['id', 'name', 'company_name', 'phone'])
                    ->mapWithKeys(fn (Supplier $s) => [(string) $s->id => $s->name . ($s->company_name ? " ({$s->company_name})" : '') . ($s->phone ? " — {$s->phone}" : '')])
                : collect(),
            'purchaseEnabled'      => (bool) Setting::get('purchase_enabled', false, 'modules'),
        ])->layout('layouts.admin.admin');
    }
}
