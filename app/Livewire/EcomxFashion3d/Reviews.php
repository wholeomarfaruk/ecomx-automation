<?php

namespace App\Livewire\EcomxFashion3d;

use App\Models\ProductReview;
use App\Models\ProductReviewHelpfulVote;
use App\Support\EcomxFashion3d\Catalog;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * All-reviews page. Built on the store's real approved ProductReviews —
 * the rating summary and star breakdown are aggregated in SQL, the list is
 * filtered/sorted in SQL and loaded a page at a time ("Show more"). Only
 * while the store has no approved review at all does it fall back to the
 * theme's demo reviews (same rule as the home Reviews section), with the
 * summary computed from those same demo items — never invented numbers.
 */
#[Layout('ecomx-fashion3d.layouts.ecomx_fashion3d')]
class Reviews extends Component
{
    protected const PER_PAGE = 12;

    public const FILTERS = ['All', 'With photos', 'With video', 'Verified'];
    public const SORTS = ['Most helpful', 'Newest', 'Highest rated', 'Lowest rated'];

    #[Url(except: 0)]
    public int $star = 0;

    #[Url(except: 'All')]
    public string $filter = 'All';

    #[Url(except: 'Most helpful')]
    public string $sort = 'Most helpful';

    public int $limit = self::PER_PAGE;

    /** True while the store has no approved review — the page shows the theme's demo reviews. */
    public bool $demo = false;

    /** ['total' => int, 'average' => float, 'positive' => int (% rated 4★+), 'dist' => [5 => n, …, 1 => n]] */
    public array $stats = [];

    /** Up to 5 review photo URLs for the hero's 3D stack. */
    public array $gallery = [];

    public function mount(): void
    {
        // #[Url] values come straight from the query string — fall back to
        // the defaults for anything that isn't one of ours.
        $this->star = ($this->star >= 1 && $this->star <= 5) ? $this->star : 0;
        $this->filter = in_array($this->filter, self::FILTERS, true) ? $this->filter : 'All';
        $this->sort = in_array($this->sort, self::SORTS, true) ? $this->sort : 'Most helpful';

        $rows = ProductReview::approved()
            ->selectRaw('rating, COUNT(*) as c')
            ->groupBy('rating')
            ->pluck('c', 'rating');

        $this->demo = $rows->sum() === 0;

        if ($this->demo) {
            $demo = collect(Catalog::reviews());
            $rows = $demo->countBy('rating');
            $this->gallery = $demo->pluck('img')->filter()->take(5)
                ->map(fn ($id) => $this->unsplash($id, 700))->values()->all();
        } else {
            $this->gallery = ProductReview::approved()
                ->whereHas('media', fn (Builder $m) => $m->where('media_type', '!=', 'video'))
                ->with(['media' => fn ($m) => $m->where('media_type', '!=', 'video')->orderBy('sort_order'), 'media.file.items'])
                ->latest()
                ->limit(5)
                ->get()
                ->map(fn (ProductReview $r) => $r->media->first()?->getUrl())
                ->filter()
                ->values()
                ->all();
        }

        $this->stats = $this->summarize($rows->all());
    }

    // --- Actions -----------------------------------------------------------

    public function setStar(int $star): void
    {
        $this->star = ($this->star === $star || $star < 1 || $star > 5) ? 0 : $star;
        $this->limit = self::PER_PAGE;
    }

    public function setFilter(string $filter): void
    {
        $this->filter = in_array($filter, self::FILTERS, true) ? $filter : 'All';
        $this->limit = self::PER_PAGE;
    }

    public function updatedSort(): void
    {
        if (! in_array($this->sort, self::SORTS, true)) {
            $this->sort = 'Most helpful';
        }
        $this->limit = self::PER_PAGE;
    }

    public function loadMore(): void
    {
        $this->limit += self::PER_PAGE;
    }

    public function resetFilters(): void
    {
        $this->star = 0;
        $this->filter = 'All';
        $this->limit = self::PER_PAGE;
    }

    /**
     * One helpful vote per device (same rules as ProductReviewsSlider).
     * Renderless: the card flips its own count/state on the client, so a
     * vote never re-sorts the list under the visitor's finger.
     */
    #[Renderless]
    public function toggleHelpful(int $reviewId): void
    {
        $device = request()->attributes->get('device');

        if (! $device || ! ProductReview::approved()->whereKey($reviewId)->exists()) {
            return;
        }

        $vote = ProductReviewHelpfulVote::where('product_review_id', $reviewId)
            ->where('device_id', $device->id)
            ->first();

        if ($vote) {
            $vote->delete();
        } else {
            ProductReviewHelpfulVote::create([
                'product_review_id' => $reviewId,
                'device_id' => $device->id,
                'vote_type' => 'helpful',
                'created_at' => now(),
            ]);
        }

        ProductReview::whereKey($reviewId)->update([
            'helpful_count' => ProductReviewHelpfulVote::where('product_review_id', $reviewId)->count(),
        ]);
    }

    // --- Data --------------------------------------------------------------

    /** @param array<int|string, int> $counts rating => count */
    protected function summarize(array $counts): array
    {
        $dist = [];
        foreach ([5, 4, 3, 2, 1] as $n) {
            $dist[$n] = (int) ($counts[$n] ?? 0);
        }

        $total = array_sum($dist);
        $sum = 0;
        foreach ($dist as $n => $c) {
            $sum += $n * $c;
        }

        return [
            'total' => $total,
            'average' => $total ? round($sum / $total, 1) : 0.0,
            'positive' => $total ? (int) round(($dist[5] + $dist[4]) / $total * 100) : 0,
            'dist' => $dist,
        ];
    }

    /** @return array{items: array, total: int, hasMore: bool} */
    protected function listing(): array
    {
        return $this->demo ? $this->demoListing() : $this->realListing();
    }

    protected function realListing(): array
    {
        $device = request()->attributes->get('device');

        $query = ProductReview::approved()
            ->when($this->star >= 1 && $this->star <= 5, fn (Builder $q) => $q->where('rating', $this->star))
            ->when($this->filter === 'With photos', fn (Builder $q) => $q->whereHas('media', fn (Builder $m) => $m->where('media_type', '!=', 'video')))
            ->when($this->filter === 'With video', fn (Builder $q) => $q->whereHas('media', fn (Builder $m) => $m->where('media_type', 'video')))
            ->when($this->filter === 'Verified', fn (Builder $q) => $q->where('is_verified_purchase', true));

        $total = (clone $query)->count();

        $query = match ($this->sort) {
            'Newest' => $query->latest()->orderByDesc('id'),
            'Highest rated' => $query->orderByDesc('rating')->latest(),
            'Lowest rated' => $query->orderBy('rating')->latest(),
            default => $query->orderByDesc('helpful_count')->latest(),
        };

        $rows = $query
            ->with([
                'media' => fn ($m) => $m->orderBy('sort_order'),
                'media.file.items',
                'product:id,name,slug',
                'customer:id,full_name',
            ])
            ->when($device, fn (Builder $q) => $q->with(['helpfulVotes' => fn ($v) => $v->where('device_id', $device->id)]))
            ->limit($this->limit + 1)
            ->get();

        $items = $rows->take($this->limit)->map(fn (ProductReview $r) => [
            'id' => $r->id,
            'name' => $r->publicAuthorName() ?: 'Customer',
            'verified' => (bool) $r->is_verified_purchase,
            'rating' => (int) $r->rating,
            'date' => $r->created_at?->format('M j, Y') ?? '',
            'text' => (string) ($r->comment ?? ''),
            'product' => $r->product->name ?? '',
            'productUrl' => ! empty($r->product?->slug) ? route('ecomx-fashion3d.product', $r->product->slug) : null,
            'media' => $r->media
                ->map(fn ($m) => ($url = $m->getUrl()) ? ['url' => $url, 'video' => $m->isVideo()] : null)
                ->filter()->values()->all(),
            'helpful' => (int) $r->helpful_count,
            'voted' => $r->relationLoaded('helpfulVotes') && $r->helpfulVotes->isNotEmpty(),
        ])->all();

        return ['items' => $items, 'total' => $total, 'hasMore' => $rows->count() > $this->limit];
    }

    protected function demoListing(): array
    {
        $items = collect(Catalog::reviews())
            ->filter(fn ($r) => ($this->star === 0 || $r['rating'] === $this->star)
                && match ($this->filter) {
                    'With photos' => ! $r['video'],
                    'With video' => $r['video'],
                    'Verified' => $r['verified'],
                    default => true,
                });

        $items = match ($this->sort) {
            'Newest' => $items->sortByDesc('id'),
            'Highest rated' => $items->sortByDesc('rating'),
            'Lowest rated' => $items->sortBy('rating'),
            default => $items->sortByDesc('helpful'),
        };

        $total = $items->count();

        $mapped = $items->take($this->limit)->map(fn ($r) => [
            'id' => $r['id'],
            'name' => $r['name'],
            'verified' => $r['verified'],
            'rating' => $r['rating'],
            'date' => $r['date'],
            'text' => $r['text'],
            'product' => $r['product'],
            'productUrl' => null,
            'media' => $r['img'] ? [['url' => $this->unsplash($r['img'], 900), 'video' => false]] : [],
            'helpful' => $r['helpful'],
            'voted' => false,
        ])->values()->all();

        return ['items' => $mapped, 'total' => $total, 'hasMore' => $total > $this->limit];
    }

    protected function unsplash(string $id, int $w): string
    {
        return config('ecomx-fashion3d.unsplash') . $id . '?q=80&w=' . $w . '&auto=format&fit=crop';
    }

    public function render()
    {
        $siteName = \App\Models\Setting::get('site_name', 'Seldom Fashion') ?: 'Seldom Fashion';

        return view('ecomx-fashion3d.livewire.reviews', $this->listing())
            ->layout('ecomx-fashion3d.layouts.ecomx_fashion3d', ['title' => "Customer reviews — {$siteName}"]);
    }
}
