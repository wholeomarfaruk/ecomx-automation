<div class="rv3d">
    @php
        $avg = $stats['average'] ?? 0;
        $maxDist = max(1, ...array_values($stats['dist'] ?? [1]));
    @endphp

    {{-- HERO — real rating summary (Reviews::mount) + a floating 3D stack of customer photos --}}
    <section class="rv3d-hero {{ $gallery ? '' : 'rv3d-hero--solo' }}">
        <div class="container rv3d-hero__inner">
            <div class="rv3d-hero__copy">
                <nav class="rv3d-crumbs" aria-label="Breadcrumb"><a href="{{ route('ecomx-fashion3d.home') }}">Home</a><span>/</span><span>Customer reviews</span></nav>
                <h1 class="rv3d-hero__title">Loved by our customers</h1>
                <p class="rv3d-hero__lead">Real words, photos and videos from people who ordered from us.</p>

                @if($stats['total'] > 0)
                    <div class="rv3d-score">
                        <span class="rv3d-score__num">{{ number_format($avg, 1) }}</span>
                        <div>
                            <span class="rv3d-stars rv3d-stars--lg" style="--fill:{{ $avg / 5 * 100 }}%" role="img" aria-label="{{ number_format($avg, 1) }} out of 5"></span>
                            <p class="rv3d-score__meta">{{ number_format($stats['total']) }} {{ $stats['total'] === 1 ? 'review' : 'reviews' }} · {{ $stats['positive'] }}% rated 4★ or higher</p>
                        </div>
                    </div>

                    <div class="rv3d-dist" role="group" aria-label="Filter by rating">
                        @foreach($stats['dist'] as $n => $count)
                            <button type="button" class="rv3d-dist__row {{ $star === $n ? 'is-on' : '' }}" wire:click="setStar({{ $n }})" aria-pressed="{{ $star === $n ? 'true' : 'false' }}" @disabled($count === 0)>
                                <span class="rv3d-dist__label">{{ $n }} ★</span>
                                <span class="rv3d-dist__bar"><span style="--w:{{ round($count / $maxDist * 100) }}%"></span></span>
                                <span class="rv3d-dist__count">{{ number_format($count) }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            @if($gallery)
                <div class="rv3d-stack" wire:ignore x-data="rvStack({{ count($gallery) }})" x-on:pointermove="tilt($event)" x-on:pointerleave="untilt()" aria-hidden="true">
                    <div class="rv3d-stack__scene" x-ref="scene">
                        @foreach($gallery as $i => $url)
                            <figure class="rv3d-stack__card" :style="cardStyle({{ $i }})">
                                <img src="{{ $url }}" alt="" loading="{{ $i < 2 ? 'eager' : 'lazy' }}" draggable="false">
                            </figure>
                        @endforeach
                    </div>
                    <span class="rv3d-stack__floor"></span>
                </div>
            @endif
        </div>
    </section>

    {{-- TOOLBAR — sticks under the header --}}
    <div class="rv3d-bar">
        <div class="container rv3d-bar__inner">
            <div class="rv3d-chips no-scrollbar">
                @foreach(\App\Livewire\EcomxFashion3d\Reviews::FILTERS as $fl)
                    <button type="button" class="rv3d-chip {{ $filter === $fl ? 'is-on' : '' }}" wire:click="setFilter('{{ $fl }}')" aria-pressed="{{ $filter === $fl ? 'true' : 'false' }}">{{ $fl }}</button>
                @endforeach
                @if($star)
                    <button type="button" class="rv3d-chip is-on rv3d-chip--star" wire:click="setStar({{ $star }})" aria-label="Clear the {{ $star }} star filter">{{ $star }} ★ <span aria-hidden="true">✕</span></button>
                @endif
            </div>
            <label class="rv3d-sort">
                <span>Sort</span>
                <select wire:model.live="sort">
                    @foreach(\App\Livewire\EcomxFashion3d\Reviews::SORTS as $so)
                        <option>{{ $so }}</option>
                    @endforeach
                </select>
            </label>
        </div>
    </div>

    {{-- LIST --}}
    <div class="container rv3d-list">
        <p class="rv3d-count" wire:loading.class="is-busy" wire:target="setStar,setFilter,sort,resetFilters">
            Showing {{ count($items) }} of {{ number_format($total) }} {{ $total === 1 ? 'review' : 'reviews' }}
        </p>

        @if($items)
            <div class="rv3d-grid" wire:loading.class="is-busy" wire:target="setStar,setFilter,sort,resetFilters">
                @foreach($items as $r)
                    @php
                        $first = $r['media'][0] ?? null;
                        $long = mb_strlen($r['text']) > 240;
                        $initials = collect(preg_split('/\s+/', trim($r['name'])))->filter()->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('');
                    @endphp
                    <article class="rv3d-card" wire:key="rv-{{ $r['id'] }}"
                        x-data="rvCard({ voted: @js($r['voted']), count: {{ (int) $r['helpful'] }}, live: {{ $demo ? 'false' : 'true' }}, id: {{ (int) $r['id'] }} })"
                        x-on:pointermove="tilt($event)" x-on:pointerleave="untilt()">
                        @if($first)
                            <div class="rv3d-card__media">
                                <a href="{{ $first['url'] }}" class="rv3d-card__shot" data-fancybox="review-{{ $r['id'] }}" @if($first['video']) data-type="html5video" @endif aria-label="Open photo">
                                    @if($first['video'])
                                        <video src="{{ $first['url'] }}#t=0.1" muted playsinline preload="metadata"></video>
                                        <span class="rv3d-card__play" aria-hidden="true">▶</span>
                                    @else
                                        <img src="{{ $first['url'] }}" alt="Photo from {{ $r['name'] }}" loading="lazy" decoding="async">
                                    @endif
                                </a>
                                {{-- The rest of this review's photos/videos join the same lightbox gallery --}}
                                @foreach(array_slice($r['media'], 1) as $m)
                                    <a href="{{ $m['url'] }}" data-fancybox="review-{{ $r['id'] }}" @if($m['video']) data-type="html5video" @endif hidden></a>
                                @endforeach
                                @if(count($r['media']) > 1)
                                    <span class="rv3d-card__more">+{{ count($r['media']) - 1 }}</span>
                                @endif
                                @if($first['video'])
                                    <span class="rv3d-card__tag">Video</span>
                                @endif
                            </div>
                        @endif

                        <div class="rv3d-card__body">
                            <div class="rv3d-card__top">
                                <span class="rv3d-stars" style="--fill:{{ $r['rating'] * 20 }}%" role="img" aria-label="{{ $r['rating'] }} out of 5"></span>
                                <span class="rv3d-card__date">{{ $r['date'] }}</span>
                            </div>

                            @if($r['text'] !== '')
                                <p class="rv3d-card__text {{ $long ? 'is-clamped' : '' }}" :class="more && 'is-open'">“{{ $r['text'] }}”</p>
                                @if($long)
                                    <button type="button" class="rv3d-card__toggle" @click="more = !more" x-text="more ? 'Show less' : 'Read more'">Read more</button>
                                @endif
                            @endif

                            @if($r['product'])
                                @if($r['productUrl'])
                                    <a href="{{ $r['productUrl'] }}" class="rv3d-card__product">On: {{ $r['product'] }} →</a>
                                @else
                                    <span class="rv3d-card__product">On: {{ $r['product'] }}</span>
                                @endif
                            @endif

                            <footer class="rv3d-card__foot">
                                <span class="rv3d-card__avatar" aria-hidden="true">{{ mb_strtoupper($initials ?: '?') }}</span>
                                <span class="rv3d-card__who">
                                    <span class="rv3d-card__name">{{ $r['name'] }}</span>
                                    @if($r['verified'])
                                        <span class="verified"><span class="verified__tick">✓</span>Verified purchase</span>
                                    @endif
                                </span>
                                <button type="button" class="rv3d-help" :class="voted && 'is-on'" :aria-pressed="voted" @click="toggleHelpful()">
                                    ↑ Helpful · <span x-text="count">{{ (int) $r['helpful'] }}</span>
                                </button>
                            </footer>
                        </div>
                    </article>
                @endforeach
            </div>

            @if($hasMore)
                <div class="rv3d-more">
                    <button type="button" class="btn btn--outline btn--pill" wire:click="loadMore" wire:loading.attr="disabled" wire:target="loadMore">
                        <span wire:loading.remove wire:target="loadMore">Show more reviews</span>
                        <span wire:loading wire:target="loadMore"><span class="spinner" style="vertical-align:-2px;margin-right:6px"></span>Loading…</span>
                    </button>
                </div>
            @endif
        @else
            <div class="rv3d-empty">
                <p class="rv3d-empty__title">No reviews match those filters.</p>
                <button type="button" class="btn btn--outline btn--pill" wire:click="resetFilters">Show all reviews</button>
            </div>
        @endif
    </div>
</div>
