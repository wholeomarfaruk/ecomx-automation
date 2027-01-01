<div>
    @if($brands->isNotEmpty())
        <section class="container section" aria-label="{{ $heading }}">
            <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:16px;margin-bottom:24px">
                <div><p class="kicker">{{ $kicker }}</p><h2 class="h-section">{{ $heading }}</h2></div>
                @if($slider)
                    <div style="display:flex;gap:8px">
                        <button type="button" class="icon-btn" aria-label="Previous brands" onclick="this.closest('section').querySelector('[data-row]').scrollBy({left:-480,behavior:'smooth'})">←</button>
                        <button type="button" class="icon-btn" aria-label="Next brands" onclick="this.closest('section').querySelector('[data-row]').scrollBy({left:480,behavior:'smooth'})">→</button>
                    </div>
                @endif
            </div>
            <div class="{{ $slider ? 'row-scroll no-scrollbar brand-row' : 'brand-grid' }}" data-row>
                @foreach($brands as $b)
                    <a href="{{ $b['url'] }}" class="brand-tile" title="{{ $b['name'] }}">
                        <span class="brand-tile__logo">
                            @if($b['logo'])
                                {{-- A missing file falls back to the name --}}
                                <img src="{{ $b['logo'] }}" alt="{{ $b['name'] }}" loading="lazy" onerror="this.replaceWith(this.alt)">
                            @else
                                {{ $b['name'] }}
                            @endif
                        </span>
                        <span class="brand-tile__meta">
                            @if($b['logo'])<span class="brand-tile__name">{{ $b['name'] }}</span>@endif
                            <span class="brand-tile__count">{{ $b['count'] }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>
