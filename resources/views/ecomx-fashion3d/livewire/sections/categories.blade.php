<section class="container section" aria-label="Categories" x-data="carousel()">
    <div class="cat-row__head">
        <h2 class="h-section">Shop by category</h2>
        <div class="cat-row__tools">
            <a href="{{ route('ecomx-fashion3d.shop') }}" class="cat-row__all">View all →</a>
            <button type="button" class="icon-btn cat-row__arrow" @click="scrollByPage(-1)" aria-label="Previous categories">←</button>
            <button type="button" class="icon-btn cat-row__arrow" @click="scrollByPage(1)" aria-label="Next categories">→</button>
        </div>
    </div>

    {{-- One swipeable row: 5 cards visible on large screens, 4 / 3 in between, 2 on phones (see _home.scss .cat-row) --}}
    {{-- No .reveal here: this section is lazy-loaded after the page's reveal observer has run, so it would stay hidden. --}}
    <div class="row-scroll no-scrollbar cat-row" x-ref="row">
        @foreach($categories as $c)
            <a href="{{ route('ecomx-fashion3d.category', $c['slug']) }}" class="cat-tile" wire:key="cat-{{ $c['slug'] }}">
                <span class="cat-tile__img">
                    <x-fashion3d::ux-img :id="$c['image'] ?? 'photo-1441986300917-64674bd600d8'" :w="400" :alt="$c['name']" />
                </span>
                <span class="cat-tile__name">{{ $c['name'] }}</span>
                <span class="cat-tile__count muted">{{ $c['count'] }}</span>
            </a>
        @endforeach
    </div>
</section>
