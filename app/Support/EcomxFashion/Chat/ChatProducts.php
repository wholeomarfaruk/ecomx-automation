<?php

namespace App\Support\EcomxFashion\Chat;

use App\Enums\Product\ProductType;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as ProductCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Finds the catalogue products a chat message is about, and shapes them for the AI prompt and the chat cards. */
class ChatProducts
{
    protected const STOPWORDS = [
        'the', 'and', 'for', 'you', 'have', 'price', 'show', 'want', 'need', 'please', 'details', 'about', 'what', 'how', 'much', 'is', 'are', 'me', 'do', 'of', 'in', 'to', 'any',
        'ami', 'amar', 'apnar', 'apnader', 'ache', 'ase', 'koto', 'dam', 'chai', 'lagbe', 'dekhan', 'dekhao', 'kinte', 'nibo', 'ki', 'ei', 'eta', 'ta', 'er',
        'আমি', 'আমার', 'আপনার', 'আপনাদের', 'আছে', 'কত', 'দাম', 'চাই', 'লাগবে', 'দেখান', 'দেখাও', 'দেখতে', 'কিনতে', 'নিব', 'নেব', 'কি', 'কী', 'এই', 'এটা', 'এটার', 'একটা', 'কোন', 'ডিটেইলস', 'বিস্তারিত', 'প্রোডাক্ট', 'জন্য',
    ];

    protected const RELATIONS = ['categories', 'variants.values.productAttributeValue.attributeValue.attribute'];

    /** @return ProductCollection<int, Product> best matches first */
    public function search(string $text, int $limit = 6): ProductCollection
    {
        $terms = $this->terms($text);

        if ($terms === []) {
            return new ProductCollection;
        }

        return $this->query()
            ->where(function (Builder $query) use ($terms) {
                foreach ($terms as $term) {
                    $like = '%' . addcslashes($term, '%_\\') . '%';
                    $query->orWhere('name', 'like', $like)
                        ->orWhere('code', 'like', $like)
                        ->orWhere('meta_keywords', 'like', $like)
                        ->orWhereHas('categories', fn ($c) => $c->where('name', 'like', $like));
                }
            })
            ->latest('id')
            ->limit(40)
            ->get()
            ->sortByDesc(fn (Product $p) => $this->score($p, $terms))
            ->take($limit)
            ->values();
    }

    /** @return ProductCollection<int, Product> */
    public function latest(int $limit = 6): ProductCollection
    {
        return $this->query()->where('stock_status', '!=', 'out_of_stock')
            ->orderByDesc('featured')->latest('id')->limit($limit)->get();
    }

    /**
     * @param  array<int, int>  $ids
     * @return ProductCollection<int, Product> keyed by id
     */
    public function byIds(array $ids): ProductCollection
    {
        return $ids === [] ? new ProductCollection : $this->query()->whereKey(array_unique($ids))->get()->keyBy('id');
    }

    /** One catalogue entry in the AI prompt. */
    public function describe(Product $p): string
    {
        $pricing = $p->cardPricing();
        $variants = $this->sellableVariants($p)->map(fn (ProductVariant $v) => $this->variantLabel($p, $v))->take(25)->implode('; ');
        $text = Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($p->short_description . ' ' . $p->description))), 500);

        return implode("\n", array_filter([
            "#{$p->id} {$p->name}" . ($p->code ? " (code {$p->code})" : ''),
            'Price: ৳' . number_format($pricing['sale'] ?? $pricing['price']) . ($pricing['sale'] !== null ? ' (regular ৳' . number_format($pricing['price']) . ')' : ''),
            'Stock: ' . ($this->inStock($p) ? 'available' : 'out of stock'),
            $p->categories->isNotEmpty() ? 'Category: ' . $p->categories->pluck('name')->implode(', ') : null,
            $variants !== '' ? "Options in stock: {$variants}" : null,
            $text !== '' ? "Details: {$text}" : null,
        ]));
    }

    /** @return array<string, mixed> one product card in the chat */
    public function card(Product $p): array
    {
        return [
            'id'       => $p->id,
            'name'     => $p->name,
            'url'      => $p->url,
            'img'      => $p->featured_image,
            ...$p->cardPricing(),
            'in_stock' => $this->inStock($p),
            // A combo's components are picked on its own page.
            'can_add'  => $this->inStock($p) && $p->product_type !== ProductType::COMBO,
            'variants' => $this->sellableVariants($p)->mapWithKeys(fn (ProductVariant $v) => [$v->id => $this->variantLabel($p, $v)])->all(),
        ];
    }

    protected function query(): Builder
    {
        return Product::query()->where('status', 'active')->with(self::RELATIONS);
    }

    protected function inStock(Product $p): bool
    {
        return $p->stock_status !== 'out_of_stock'
            && ($p->product_type !== ProductType::VARIABLE || $this->sellableVariants($p)->isNotEmpty());
    }

    protected function sellableVariants(Product $p): Collection
    {
        return $p->variants->where('status', 'active')->filter(fn (ProductVariant $v) => (float) $v->stock_quantity > 0)->sortBy('sort_order');
    }

    protected function variantLabel(Product $p, ProductVariant $v): string
    {
        return (implode(' / ', $v->options_map) ?: ($v->sku ?: "#{$v->id}")) . ' — ৳' . number_format($p->unitPricing($v)['discounted']);
    }

    /** @return list<string> */
    protected function terms(string $text): array
    {
        $words = preg_split('/[^\p{L}\p{M}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $terms = [];

        foreach ($words as $word) {
            if (mb_strlen($word) < 2 || in_array($word, self::STOPWORDS, true)) {
                continue;
            }

            // "শাড়ির", "শাড়িগুলো" → "শাড়ি": the stem also matches the full word's products.
            $stem = preg_replace('/(গুলোর|গুলো|গুলার|গুলা|টার|টা|টি|ের|র)$/u', '', $word);
            $terms[] = mb_strlen((string) $stem) >= 3 ? $stem : $word;
        }

        return array_slice(array_values(array_unique($terms)), 0, 8);
    }

    /** @param list<string> $terms */
    protected function score(Product $p, array $terms): int
    {
        $name = mb_strtolower($p->name . ' ' . $p->code);
        $other = mb_strtolower($p->meta_keywords . ' ' . $p->categories->pluck('name')->implode(' '));

        return array_sum(array_map(
            fn (string $t) => (str_contains($name, $t) ? 3 : 0) + (str_contains($other, $t) ? 1 : 0),
            $terms
        ));
    }
}
