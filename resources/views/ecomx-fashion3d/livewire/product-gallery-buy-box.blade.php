<div>
@php
    // $stage comes from render() — see ProductGalleryBuyBox::stageConfig().
    $rail = $stage['rail'];
    $hasRail = count($rail) > 1;
    $firstSlide = collect($hasColors ? ($stage['colors'][$selectedColorIndex]['media'] ?? []) : $stage['media'])->first();

    $stockState = $this->currentStockStatus;
    $soldOut = $stockState === 'out_of_stock';
    $cartPick = ['productId' => $productId, 'variantId' => $this->selectedVariantId, 'needsSize' => $hasSizes && ! $selectedSize];
    $blurb = $product['shortDesc'] ?: \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($product['desc']))), 240);
    $compare = $this->currentComparePrice;
    $savePct = $compare ? (int) round((1 - $this->currentPrice / $compare) * 100) : 0;
@endphp

{{-- 3D stage hero. stage3d (app.js) owns the rail + stage on the client: --}}
{{-- picking a colour flies its image from the rail into the stage and --}}
{{-- re-tints the whole hero, with no round trip — then calls selectColor() --}}
{{-- so the server-rendered price / stock / sizes / buttons stay real. --}}
{{-- wire:ignore.self keeps the tint (inline CSS vars + data-tone) across --}}
{{-- re-renders; the rail and stage are wire:ignore so a re-render never --}}
{{-- interrupts an animation. --}}
<section class="p3d {{ $hasRail ? '' : 'p3d--norail' }}" data-tone="light" wire:ignore.self x-data="stage3d(@js($stage))">
    <div class="p3d__inner">
        @if($hasRail)
            <aside class="p3d__rail" wire:ignore aria-label="{{ $hasColors ? 'Colours' : 'Images' }}">
                <div class="p3d__rail-list no-scrollbar">
                    @foreach($rail as $i => $item)
                        <button type="button" class="p3d__rail-item {{ $item['soldOut'] ? 'is-soldout' : '' }}"
                            :class="railActive === {{ $i }} && 'is-active'"
                            :aria-pressed="railActive === {{ $i }}"
                            :tabindex="railActive === {{ $i }} ? -1 : 0"
                            @click="pickRail({{ $i }}, $el)"
                            aria-label="{{ $item['label'] ?? 'Image ' . ($i + 1) }}">
                            <span class="p3d__rail-img">
                                @if($item['thumb'])
                                    <img src="{{ $item['thumb'] }}" alt="" loading="lazy" draggable="false">
                                @else
                                    <span class="p3d__rail-play">▶</span>
                                @endif
                                @if($item['tint'])
                                    <span class="p3d__rail-dot" style="background:{{ $item['tint'] }}"></span>
                                @endif
                            </span>
                            @if($item['label'])
                                <span class="p3d__rail-label">{{ $item['label'] }}</span>
                            @endif
                            @if($item['soldOut'])
                                <span class="p3d__rail-sold">Sold out</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </aside>
        @endif

        <div class="p3d__head">
            <nav class="p3d__crumbs" aria-label="Breadcrumb">
                <a href="{{ route('ecomx-fashion3d.home') }}">Home</a><span>/</span>
                <a href="{{ route('ecomx-fashion3d.category') }}">{{ $product['cat'] }}</a>
            </nav>
            <h1 class="p3d__title">{{ $product['name'] }}</h1>
            @if($hasColors)
                <p class="p3d__variant" wire:ignore><span class="p3d__variant-dot"></span><span x-text="colorName">{{ $colors[$selectedColorIndex]['name'] ?? '' }}</span></p>
            @endif
        </div>

        <div class="p3d__stagewrap">
            <div class="p3d__stage" wire:ignore x-ref="stage"
                x-on:pointerdown="onDown($event)" x-on:pointermove="onMove($event)" x-on:pointerup="onUp($event)"
                x-on:pointercancel="onCancel()" x-on:pointerleave="onLeave($event)"
                role="region" aria-roledescription="carousel" aria-label="Product images">
                <div class="p3d__glow"></div>
                <div class="p3d__floor"></div>
                <div class="p3d__scene">
                    <div class="p3d__tilt" x-ref="tilt">
                        @if($firstSlide)
                            <div class="p3d__card p3d__card--photo">
                                <div class="p3d__float">
                                    @if($firstSlide['video'])
                                        <video class="p3d__media" src="{{ $firstSlide['img'] }}" muted loop autoplay playsinline></video>
                                    @else
                                        <img class="p3d__media" src="{{ $firstSlide['img'] }}" alt="{{ $product['name'] }}" draggable="false" fetchpriority="high">
                                    @endif
                                </div>
                            </div>
                        @else
                            <div class="p3d__empty">No image yet</div>
                        @endif
                    </div>
                </div>

                <button type="button" class="p3d__nav p3d__nav--prev" x-show="slides.length > 1" x-cloak @click.stop="step(-1)" aria-label="Previous image">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                </button>
                <button type="button" class="p3d__nav p3d__nav--next" x-show="slides.length > 1" x-cloak @click.stop="step(1)" aria-label="Next image">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                </button>
                <div class="p3d__dots" x-show="slides.length > 1" x-cloak>
                    <template x-for="(s, i) in slides" :key="setKey + '-' + i">
                        <button type="button" :class="i === index && 'is-on'" @click.stop="goTo(i)" :aria-label="'Image ' + (i + 1)"></button>
                    </template>
                </div>
            </div>

            <button type="button" class="p3d__wish {{ $this->isWished ? 'is-on' : '' }}" wire:click="toggleWishlist({{ $productId }}, {{ $this->selectedVariantId ?? 'null' }})" wire:loading.attr="disabled" wire:target="toggleWishlist" aria-label="Wishlist">
                <x-fashion3d::icon name="heart" />
            </button>
        </div>

        <div class="p3d__info">
            @if($hasSizes)
                <div class="p3d__sizes {{ $showSizePrompt ? 'is-spot' : '' }}" data-pdp-sizes>
                    <div class="p3d__row">
                        <span class="p3d__label">Select Size</span>
                        @if($product['sizeGuide'])
                            <button type="button" class="p3d__link" wire:click="toggleSizeGuide">Size guide</button>
                        @endif
                    </div>
                    @if($showSizePrompt)
                        <p class="p3d__prompt">Choose your size first</p>
                    @endif
                    <div class="p3d__size-list">
                        @foreach($sizes as $z)
                            <button type="button" class="p3d__size {{ $selectedSize === $z ? 'is-on' : '' }}" aria-pressed="{{ $selectedSize === $z ? 'true' : 'false' }}" @if($this->isSizeOutOfStock($z)) disabled @endif wire:click="selectSize('{{ $z }}')">{{ $z }}</button>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($blurb)
                <p class="p3d__desc">{{ $blurb }}</p>
            @endif

            <div class="p3d__price-row">
                <span class="p3d__price">৳{{ number_format($this->currentPrice) }}</span>
                @if($compare !== null)
                    <span class="p3d__price-old">৳{{ number_format($compare) }}</span>
                    @if($savePct > 0)<span class="p3d__save">−{{ $savePct }}%</span>@endif
                @endif
                <span class="p3d__stock p3d__stock--{{ str_replace('_', '-', $stockState) }}">
                    <span class="p3d__stock-dot"></span>{{ ['low_stock' => 'Low stock', 'out_of_stock' => 'Out of stock', 'backorder' => 'Backorder'][$stockState] ?? 'In stock' }}
                </span>
            </div>

            @if($flashSale && $compare !== null)
                <div class="p3d__pill" x-data="countdown()">⚡ Flash sale ends in <b x-text="h"></b>:<b x-text="m"></b>:<b x-text="s"></b></div>
            @endif

            @if($offers !== [])
                <div class="p3d__offers">
                    @foreach($offers as $offer)
                        <span class="p3d__pill">🎁 {{ $offer['label'] }} <span style="opacity:.75">· {{ $offer['name'] }}</span></span>
                    @endforeach
                </div>
            @endif

            {{-- Buy actions — cartAction (app.js) calls CartManager directly --}}
            <div class="p3d__actions" data-pdp-buy>
                <button type="button" class="p3d__btn p3d__btn--buy" x-data="cartAction" data-cart="{{ json_encode($cartPick) }}" wire:loading.attr="data-picking" wire:target="selectColor,selectSize" @click="send($el, true)" @disabled($soldOut)>
                    @if($soldOut)
                        Sold out
                    @else
                        <span x-show="busy" x-cloak><span class="spinner" style="border-color:currentColor;border-top-color:transparent;vertical-align:-2px"></span></span>
                        <span x-show="!busy">Buy Now</span>
                    @endif
                </button>
                <button type="button" class="p3d__btn p3d__btn--cart" x-data="cartAction" data-cart="{{ json_encode($cartPick) }}" wire:loading.attr="data-picking" wire:target="selectColor,selectSize" @click="send($el, false)" @disabled($soldOut)>
                    <span x-show="busy" x-cloak><span class="spinner" style="border-color:currentColor;border-top-color:transparent;vertical-align:-2px"></span></span>
                    <span x-show="!busy && added" x-cloak>Added ✓</span>
                    <span x-show="!busy && !added">Add to Cart</span>
                    <svg x-show="!busy && !added" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>
                </button>
            </div>
        </div>
    </div>
</section>

{{-- Details below the hero, on the theme's normal background --}}
<div class="container p3d-more">
    <div class="p3d-more__grid">
        <div class="p3d-more__acc" x-data="{ open: 0 }">
            @if(trim(strip_tags($product['desc'])) !== '')
                <div class="p3d-more__item">
                    <button type="button" class="accordion__head" @click="open = open === 0 ? -1 : 0">Description <span x-text="open === 0 ? '−' : '+'"></span></button>
                    <div x-show="open === 0" x-collapse class="p3d-more__body">{!! $product['desc'] !!}</div>
                </div>
            @endif
            <div class="p3d-more__item">
                <button type="button" class="accordion__head" @click="open = open === 1 ? -1 : 1">Shipping &amp; returns <span x-text="open === 1 ? '−' : '+'"></span></button>
                <div x-show="open === 1" x-collapse class="p3d-more__body">Inside Dhaka in 24–48 hours, nationwide in 3–5 days. bKash, Nagad, card and cash on delivery accepted. 30-day returns, free of charge.</div>
            </div>
        </div>

        <div class="p3d-more__side">
            @if($orderWhatsapp = \App\Support\ContactInfo::whatsappUrl('Hi, I want to order: ' . $product['name']))
                <a href="{{ $orderWhatsapp }}" target="_blank" rel="noopener" class="p3d-more__wa"><x-fashion3d::icon name="whatsapp" /> Order on WhatsApp</a>
            @endif

            <div class="timeline">
                @php $tl = [['M4 12.5l5 5L20 6.5','Purchase','Today','on'],['M21 8V21H3V8M1 3h22v5H1zM10 12h4','Processing','Tomorrow','mid'],['M1 3h15v13H1zM16 8h4l3 3v5h-7V8zM5.5 21a2 2 0 100-4 2 2 0 000 4zM18.5 21a2 2 0 100-4 2 2 0 000 4z','Delivery','In 3 days','off']]; @endphp
                @foreach($tl as $i => [$path,$label,$sub,$state])
                    <div class="timeline__step">
                        @if(!$loop->last)<span class="timeline__bar" style="background:{{ $state==='on' ? 'var(--pri)' : 'rgba(var(--pri-rgb),.15)' }}"></span>@endif
                        <span class="timeline__dot" style="background:{{ $state==='on'?'var(--pri)':'var(--sec)' }};color:{{ $state==='on'?'var(--sec)':($state==='mid'?'var(--ac2)':'rgba(var(--pri-rgb),.55)') }};border:1.5px solid {{ $state==='on'?'var(--pri)':($state==='mid'?'var(--ac)':'rgba(var(--pri-rgb),.2)') }}">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $path }}"/></svg>
                        </span>
                        <span style="font-size:11.5px;font-weight:600">{{ $label }} <span class="muted" style="font-weight:400">· {{ $sub }}</span></span>
                    </div>
                @endforeach
            </div>

            <div class="pdp-share" wire:ignore x-data="{
                url: window.location.href.split('#')[0],
                text: @js($product['name']),
                copied: false,
                canNative: !!navigator.share,
                enc(v) { return encodeURIComponent(v); },
                open(href) { window.open(href, '_blank', 'noopener,width=600,height=560'); },
                native() { navigator.share({ title: this.text, text: this.text, url: this.url }).catch(() => {}); },
                copy() {
                    const done = () => { this.copied = true; setTimeout(() => this.copied = false, 1800); };
                    if (navigator.clipboard) { navigator.clipboard.writeText(this.url).then(done); return; }
                    const t = document.createElement('textarea'); t.value = this.url; document.body.appendChild(t); t.select(); document.execCommand('copy'); t.remove(); done();
                },
            }">
                <span class="pdp-share__label">Share</span>
                <div class="pdp-share__list">
                    <button type="button" class="pdp-share__btn pdp-share__btn--fb" @click="open('https://www.facebook.com/sharer/sharer.php?u=' + enc(url))" aria-label="Share on Facebook">
                        <svg viewBox="0 0 24 24" fill="currentColor" width="16" height="16"><path d="M13.5 22v-8.2h2.8l.4-3.2h-3.2V8.5c0-.9.3-1.6 1.6-1.6h1.7V4.1c-.3 0-1.3-.1-2.5-.1-2.5 0-4.2 1.5-4.2 4.3v2.4H7.3v3.2h2.8V22z"></path></svg>
                    </button>
                    <button type="button" class="pdp-share__btn pdp-share__btn--wa" @click="open('https://wa.me/?text=' + enc(text + ' ' + url))" aria-label="Share on WhatsApp">
                        <svg viewBox="0 0 24 24" fill="currentColor" width="16" height="16"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.25-1.38a9.9 9.9 0 0 0 4.79 1.22h.01c5.46 0 9.9-4.45 9.9-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2zm5.52 11.99c-.25-.12-1.47-.72-1.69-.81-.23-.08-.39-.12-.56.12-.16.25-.64.81-.79.98-.14.16-.29.18-.54.06-.25-.12-1.05-.39-1.99-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.01-.38.11-.5.11-.11.25-.29.37-.43.12-.14.16-.25.25-.41.08-.16.04-.31-.02-.43-.06-.12-.56-1.34-.76-1.84-.2-.48-.4-.42-.56-.43h-.48c-.16 0-.43.06-.66.31-.23.25-.86.85-.86 2.07 0 1.22.89 2.4 1.01 2.56.12.16 1.75 2.67 4.23 3.74.59.26 1.05.41 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.47-.6 1.68-1.18.21-.58.21-1.07.14-1.18-.06-.11-.22-.17-.47-.29z"></path></svg>
                    </button>
                    <button type="button" class="pdp-share__btn pdp-share__btn--x" @click="open('https://twitter.com/intent/tweet?text=' + enc(text) + '&url=' + enc(url))" aria-label="Share on X">
                        <svg viewBox="0 0 24 24" fill="currentColor" width="14" height="14"><path d="M17.75 3h3.07l-6.7 7.66L22 21h-6.17l-4.83-6.32L5.47 21H2.4l7.17-8.2L2 3h6.33l4.37 5.77zm-1.08 16.18h1.7L7.4 4.73H5.58z"></path></svg>
                    </button>
                    <button type="button" class="pdp-share__btn pdp-share__btn--copy" :class="copied && 'is-copied'" @click="copy()" aria-label="Copy link">
                        <svg x-show="!copied" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="15" height="15"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path></svg>
                        <svg x-show="copied" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" width="15" height="15"><path d="M20 6 9 17l-5-5"></path></svg>
                    </button>
                    <button type="button" class="pdp-share__btn pdp-share__btn--more" x-show="canNative" x-cloak @click="native()" aria-label="More share options">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="15" height="15"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"></path></svg>
                    </button>
                </div>
                <span class="pdp-share__toast" x-show="copied" x-cloak x-transition.opacity>Link copied</span>
            </div>

            <div class="muted" style="display:flex;gap:18px;flex-wrap:wrap;font-size:12px">
                <span>↺ 30-day returns · COD available</span>
                <span>✦ Made in Bangladesh</span>
            </div>
        </div>
    </div>
</div>

{{-- Size guide modal --}}
@if($showSizeGuide)
    <div class="modal" wire:click.self="toggleSizeGuide">
        <div class="modal__box modal__box--lg">
            <div class="modal__head"><p class="modal__title" style="font-size:28px">Size guide</p><button type="button" class="modal__close" wire:click="toggleSizeGuide">✕</button></div>
            <style>
                .size-guide-content{font-size:14px;line-height:1.7;overflow-x:auto}
                .size-guide-content table{width:100%;border-collapse:collapse;margin:0 0 14px}
                .size-guide-content th,.size-guide-content td{border:1px solid #e5e7eb;padding:8px 12px;text-align:left}
                .size-guide-content th,.size-guide-content tr:first-child td{background:#f9fafb;font-weight:600}
                .size-guide-content img{max-width:100%;height:auto}
                .size-guide-content p{margin:0 0 10px}
            </style>
            <div class="size-guide-content">{!! $product['sizeGuide'] !!}</div>
        </div>
    </div>
@endif

{{-- Floating buy bar — stickyBuyBar (app.js) shows it only while the main --}}
{{-- buy buttons ([data-pdp-buy]) are off screen. wire:ignore.self so --}}
{{-- re-renders (colour/size picks) update the price/pick inside but never --}}
{{-- reset the bar's own shown/hidden state. --}}
@unless($soldOut)
    @php $buybarThumb = collect($media)->firstWhere('video', false)['img'] ?? null; @endphp
    <div class="buybar" wire:key="buybar-{{ $productId }}" wire:ignore.self x-data="stickyBuyBar" x-show="show" x-cloak
        x-transition:enter-start="buybar--off" x-transition:leave-end="buybar--off" role="region" aria-label="Quick buy">
        <div class="container buybar__inner">
            <div class="buybar__prod">
                @if($buybarThumb)
                    <img class="buybar__thumb" src="{{ $buybarThumb }}" alt="">
                @endif
                <div class="buybar__meta">
                    <span class="buybar__name">{{ $product['name'] }}</span>
                    <span class="buybar__price">
                        ৳{{ number_format($this->currentPrice) }}
                        @if($compare !== null)
                            <span class="price--old">৳{{ number_format($compare) }}</span>
                        @endif
                    </span>
                </div>
            </div>
            <div class="buybar__actions">
                <button type="button" class="btn btn--primary buybar__btn" x-data="cartAction" data-cart="{{ json_encode($cartPick) }}" wire:loading.attr="data-picking" wire:target="selectColor,selectSize" @click="revealSizes($el); send($el, false)">
                    <span x-show="busy" x-cloak><span class="spinner" style="border-color:currentColor;border-top-color:transparent;vertical-align:-2px"></span></span>
                    <span x-show="!busy && added" x-cloak>Added ✓</span>
                    <span x-show="!busy && !added">Add to Cart</span>
                </button>
                <button type="button" class="btn btn--outline buybar__btn buybar__btn--buy" x-data="cartAction" data-cart="{{ json_encode($cartPick) }}" wire:loading.attr="data-picking" wire:target="selectColor,selectSize" @click="revealSizes($el); send($el, true)">
                    <span x-show="busy" x-cloak><span class="spinner" style="border-color:currentColor;border-top-color:transparent;vertical-align:-2px"></span></span>
                    <span x-show="!busy">Buy Now</span>
                </button>
            </div>
        </div>
    </div>
@endunless
</div>
