{{--
    ar-premium-loafer — Bangla single-product sales page (AR Emporium loafer).
    Rendered as ArPremiumLoafer::render()'s view inside
    layouts/landingpage/landingpage.blade.php, which owns <html>/<head>/<body>,
    title/meta, GTM and Livewire scripts — this file is content only, wrapped
    in ONE root element (Livewire requires a single root).

    Ordering is by WhatsApp: the form builds a wa.me message from the
    visitor's inputs (the engine has no checkout wiring yet — see
    docs/landing-page-engine/02-phase-1-core.md).

    Admin-entered numbers may be typed in Bangla digits or with commas, and
    PageForm doesn't enforce schema.json's rules, so every number is
    normalised here and every list may be empty.
--}}
@php
    $toInt = function ($v) {
        $v = strtr((string) ($v ?? ''), ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
        $v = preg_replace('/\D/', '', $v);

        return $v === '' ? 0 : (int) $v;
    };
    $bn = fn ($v) => strtr((string) $v, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
    $money = fn (int $v) => '৳' . $bn(number_format($v));
    $list = fn ($items) => collect(is_array($items) ? $items : []);

    $green = $data->style->green_color ?? '' ?: '#12301f';
    $brass = $data->style->brass_color ?? '' ?: '#c9a24b';

    $price = $toInt($data->hero->price ?? 0);
    $oldPrice = $toInt($data->hero->old_price ?? 0);
    $discount = $oldPrice > $price && $price > 0 ? (int) round(($oldPrice - $price) / $oldPrice * 100) : 0;

    $chips = $list($data->hero->chips ?? [])->filter(fn ($i) => trim($i->text ?? '') !== '');
    $painItems = $list($data->pain->items ?? [])->filter(fn ($i) => trim($i->text ?? '') !== '');
    $features = $list($data->features->items ?? [])->filter(fn ($i) => trim($i->title ?? '') !== '');
    // Hero slider: the single "Product photo" stays the first slide (pages saved
    // before the slider existed keep working), then any extra photos.
    $heroSlides = collect([$data->hero->image_url ?? ''])
        ->concat($list($data->hero->images ?? [])->pluck('image'))
        ->map(fn ($src) => trim((string) $src))->filter()->unique()->values();
    $galleryImages = $list($data->gallery->items ?? [])
        ->filter(fn ($i) => trim($i->image ?? '') !== '')->values();
    // Mobile gallery: 2 columns x up to 3 rows per slide.
    $galleryRows = max(1, min(3, (int) ceil($galleryImages->count() / 2)));
    $sizeChartImage = trim((string) ($data->size_chart->image ?? ''));
    $reviews = $list($data->reviews->items ?? [])->filter(fn ($i) => trim($i->image ?? '') !== '')->values();
    $offerPoints = $list($data->offer->points ?? [])->filter(fn ($i) => trim($i->text ?? '') !== '');
    $faqs = $list($data->faq->items ?? [])->filter(fn ($i) => trim($i->question ?? '') !== '');

    $order = $data->order ?? new \stdClass;
    $colors = $list($order->colors ?? [])->pluck('name')->map(fn ($c) => trim((string) $c))->filter()->values();
    $sizes = $list($order->sizes ?? [])->pluck('size')->map(fn ($s) => trim((string) $s))->filter()->values();
    $defaultSize = trim($order->default_size ?? '');
    $delivery = [
        ['label' => $order->inside_label ?? 'ঢাকার ভেতরে', 'charge' => $toInt($order->inside_charge ?? 0)],
        ['label' => $order->outside_label ?? 'ঢাকার বাইরে', 'charge' => $toInt($order->outside_charge ?? 0)],
    ];
    $waNumber = preg_replace('/\D/', '', strtr((string) ($order->whatsapp_number ?? ''), ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']));
    $showCountdown = ($data->offer->show_countdown ?? 'yes') !== 'no';
    $productName = trim($order->product_name ?? '') ?: ($data->hero->title ?? '');
    $ctaText = $data->hero->cta_text ?? 'এখনই অর্ডার করুন';
@endphp
<div class="arpl" style="--green:{{ $green }};--brass:{{ $brass }}">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Noto+Serif+Bengali:wght@600;800&display=swap">
<style>
:root{--ink:#10231b;--green2:#1b4430;--bg:#f6f4ee;--card:#fff;--text:#1c2a22;--mute:#5b6a61;--line:#e0dccf;--red:#b3261e;color-scheme:light}
@media (prefers-color-scheme:dark){:root{--bg:#0c1712;--card:#14241b;--text:#eae7dc;--mute:#9fb0a5;--line:#243a2e;color-scheme:dark}}
html{scroll-behavior:smooth}
body{margin:0;background:var(--bg);color:var(--text)}
.arpl{font:400 17px/1.75 "Hind Siliguri",system-ui,sans-serif;background:var(--bg);color:var(--text);padding-bottom:env(safe-area-inset-bottom,0px)}
.arpl *{box-sizing:border-box}
.arpl h1,.arpl h2,.arpl h3{font-family:"Noto Serif Bengali","Hind Siliguri",serif;line-height:1.35;margin:0}
.arpl .w{max-width:1040px;margin:0 auto;padding:0 20px}
.arpl section{padding:56px 0}
.arpl h2{font-size:clamp(24px,4.4vw,34px);font-weight:800;margin-bottom:8px}
.arpl .lead{color:var(--mute);margin:0 0 28px;max-width:60ch}
.arpl .btn{display:inline-block;background:var(--brass);color:#1a1405;font:700 18px "Hind Siliguri",sans-serif;padding:15px 30px;border-radius:6px;text-decoration:none;border:0;cursor:pointer}
.arpl .btn:hover{filter:brightness(1.06)}
.arpl .btn:focus-visible,.arpl input:focus-visible,.arpl select:focus-visible,.arpl summary:focus-visible{outline:3px solid #fff;outline-offset:2px;box-shadow:0 0 0 5px var(--green2)}
.arpl .bar{background:var(--ink);color:#f3e6bf;text-align:center;font-size:15px;padding:9px 12px;font-weight:500}
.arpl .hero{background:var(--green);color:#f4f1e6;padding:48px 0 56px}
.arpl .hero .w{display:grid;grid-template-columns:1.1fr .9fr;gap:36px;align-items:center}
.arpl .hero h1{font-size:clamp(30px,6vw,50px);font-weight:800;margin-bottom:14px}
.arpl .hero p{color:#cfd9d1;margin:0 0 20px;max-width:46ch}
.arpl .price{display:flex;align-items:baseline;flex-wrap:wrap;gap:14px;margin:0 0 22px}
.arpl .price b{font:800 42px "Noto Serif Bengali",serif;color:var(--brass)}
.arpl .price s{color:#9db1a5;font-size:22px}
.arpl .price span{background:var(--red);color:#fff;font-size:14px;font-weight:700;padding:2px 10px;border-radius:4px}
.arpl .chips{display:flex;flex-wrap:wrap;gap:8px 18px;margin-top:20px;font-size:15px;color:#cfd9d1}
.arpl .chips i{font-style:normal;color:var(--brass);margin-right:6px}
.arpl .shoe{background:var(--green2);border-radius:14px;padding:18px}
.arpl .shoe svg{width:100%;height:auto;display:block;border-radius:8px}
/* Carousel (hero slider + gallery): native scroll-snap track, autoplay/dots in the script below. */
.arpl .hero .w>*,.arpl .car{min-width:0}
.arpl .car{position:relative;--gap:0px}
.arpl .car__track{display:grid;grid-auto-flow:column;grid-auto-columns:100%;gap:var(--gap);overflow-x:auto;scroll-snap-type:x mandatory;scrollbar-width:none;overscroll-behavior-x:contain;-webkit-overflow-scrolling:touch}
.arpl .car__track::-webkit-scrollbar{display:none}
.arpl .car__item{display:block;scroll-snap-align:start;aspect-ratio:1;border-radius:8px;overflow:hidden;background:rgba(0,0,0,.08);cursor:zoom-in}
.arpl .car__item img{width:100%;height:100%;object-fit:cover;display:block}
.arpl .car__dots{display:flex;justify-content:center;gap:7px;margin-top:12px}
.arpl .car__dots button{width:8px;height:8px;border-radius:99px;border:0;padding:0;background:currentColor;opacity:.3;cursor:pointer;transition:all .2s}
.arpl .car__dots button.on{opacity:1;width:22px;background:var(--brass)}
.arpl .shoe .car__dots{color:#cfd9d1}
.arpl .car--grid{--gap:14px;color:var(--mute)}
.arpl .car--grid .car__track{grid-template-rows:1fr;grid-auto-columns:calc((100% - 2 * var(--gap)) / 3)}
.arpl .car--grid .car__item{border-radius:10px;border:1px solid var(--line)}
/* Lightbox */
.arpl .lb{width:100vw;height:100vh;height:100dvh;max-width:none;max-height:none;margin:0;padding:0;border:0;background:rgba(8,14,11,.94);color:#fff;overscroll-behavior:contain;touch-action:pan-y}
.arpl .lb::backdrop{background:transparent}
.arpl .lb[open]{display:flex;align-items:center;justify-content:center}
.arpl .lb img{max-width:calc(100% - 24px);max-height:calc(100% - 110px);object-fit:contain;user-select:none;-webkit-user-drag:none}
.arpl .lb button{position:absolute;border:0;border-radius:99px;background:rgba(255,255,255,.14);color:#fff;width:46px;height:46px;font-size:24px;line-height:1;cursor:pointer}
.arpl .lb button:hover{background:rgba(255,255,255,.26)}
.arpl .lb__close{top:14px;right:14px}
.arpl .lb__prev{left:14px;top:50%;transform:translateY(-50%)}
.arpl .lb__next{right:14px;top:50%;transform:translateY(-50%)}
.arpl .lb__count{position:absolute;bottom:18px;left:0;right:0;text-align:center;font-size:15px;color:#cfd9d1}
.arpl .tag{display:block;text-align:center;color:#cfd9d1;font-size:14px;margin-top:8px}
.arpl .g3{display:grid;grid-template-columns:repeat(3,1fr);gap:18px}
.arpl .c{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:22px}
.arpl .c h3{font-size:19px;margin-bottom:6px}
.arpl .c p{margin:0;color:var(--mute);font-size:16px}
.arpl .pain{background:var(--ink);color:#eae7dc}
.arpl .pain .lead{color:#b9c6bd}
.arpl .pain ul{list-style:none;padding:0;margin:0 0 20px;display:grid;gap:10px}
.arpl .pain li{padding-left:30px;position:relative}
.arpl .pain li:before{content:"✕";position:absolute;left:0;color:#ff8f86;font-weight:700}
.arpl .pain .fix{background:var(--green2);border-left:4px solid var(--brass);padding:16px 20px;border-radius:6px;font-weight:600}
.arpl .szc{display:block;border:1px solid var(--line);border-radius:10px;overflow:hidden;background:var(--card);cursor:zoom-in}
.arpl .szc img{width:100%;height:auto;display:block}
/* Review screenshots: 3 per view, natural height so no text gets cropped. */
.arpl .car--rev{--gap:14px;color:var(--mute)}
.arpl .car--rev .car__track{grid-auto-columns:calc((100% - 2 * var(--gap)) / 3);align-items:start}
.arpl .car--rev .car__item{aspect-ratio:auto;border-radius:10px;border:1px solid var(--line);background:var(--bg)}
.arpl .car--rev .car__item img{height:auto}
.arpl .offer{background:var(--green);color:#f4f1e6}
.arpl .offer .w{display:grid;grid-template-columns:.9fr 1.1fr;gap:36px;align-items:start}
.arpl .offer .lead{color:#cfd9d1}
.arpl .cd{display:flex;gap:10px;margin:0 0 18px}
.arpl .cd div{background:var(--ink);border-radius:8px;padding:10px 0;min-width:64px;text-align:center}
.arpl .cd b{display:block;font:800 26px "Noto Serif Bengali",serif;color:var(--brass);line-height:1.2}
.arpl .cd span{font-size:13px;color:#b9c6bd}
.arpl .list{list-style:none;padding:0;margin:0;display:grid;gap:8px;color:#e3eae5}
.arpl .list li:before{content:"✓";color:var(--brass);margin-right:10px;font-weight:700}
.arpl form{background:var(--card);color:var(--text);border-radius:12px;padding:24px;display:grid;gap:14px}
.arpl form h3{font-size:21px}
.arpl label{font-weight:600;font-size:15px;display:grid;gap:5px}
.arpl input,.arpl select{font:400 17px "Hind Siliguri",sans-serif;padding:12px;border:1.5px solid var(--line);border-radius:6px;background:var(--bg);color:var(--text);width:100%}
.arpl .sum{background:var(--bg);border:1px dashed var(--line);border-radius:8px;padding:12px 14px;font-size:15px;display:grid;gap:4px}
.arpl .sum div{display:flex;justify-content:space-between}
.arpl .sum .t{font-weight:700;border-top:1px solid var(--line);padding-top:6px;margin-top:2px}
.arpl form .btn{width:100%;text-align:center}
.arpl .note{font-size:14px;color:var(--mute);text-align:center;margin:0}
.arpl .warn{font-size:14px;color:var(--red);text-align:center;margin:0;font-weight:600}
.arpl details{background:var(--card);border:1px solid var(--line);border-radius:8px;margin-bottom:10px}
.arpl summary{cursor:pointer;padding:15px 18px;font-weight:600}
.arpl details p{margin:0;padding:0 18px 16px;color:var(--mute)}
.arpl footer{background:var(--ink);color:#9fb0a5;text-align:center;padding:30px 20px 90px;font-size:15px}
.arpl footer b{color:#f3e6bf}
.arpl .sticky{display:none}
@media (max-width:760px){
.arpl .hero .w,.arpl .offer .w,.arpl .g3{grid-template-columns:1fr}
.arpl .car--grid{--gap:10px}
.arpl .car--grid .car__track{grid-template-rows:repeat(var(--rows,3),auto);grid-auto-columns:calc((100% - var(--gap)) / 2)}
.arpl .car--rev{--gap:10px}
.arpl .car--rev .car__track{grid-auto-columns:calc((100% - var(--gap)) / 2)}
.arpl .lb__prev,.arpl .lb__next{display:none}
.arpl section{padding:42px 0}
.arpl .sticky{display:flex;position:fixed;left:0;right:0;bottom:0;padding:10px 14px calc(10px + env(safe-area-inset-bottom,0px));background:var(--ink);z-index:9;gap:10px;align-items:center;justify-content:space-between}
.arpl .sticky b{color:var(--brass);font:800 22px "Noto Serif Bengali",serif}
.arpl .sticky .btn{padding:11px 22px;font-size:16px}
}
@media (prefers-reduced-motion:reduce){html{scroll-behavior:auto}}
</style>

@if(trim($data->topbar->text ?? '') !== '')
    <div class="bar">{{ $data->topbar->text }}</div>
@endif

<header class="hero">
    <div class="w">
        <div>
            <h1>{{ $data->hero->title ?? '' }}</h1>
            @if(trim($data->hero->subtitle ?? '') !== '')<p>{{ $data->hero->subtitle }}</p>@endif
            @if($price > 0)
                <div class="price">
                    <b>{{ $money($price) }}</b>
                    @if($discount > 0)<s>{{ $money($oldPrice) }}</s><span>{{ $bn($discount) }}% ছাড়</span>@endif
                </div>
            @endif
            <a class="btn" href="#order">{{ $ctaText }}</a>
            @if($chips->isNotEmpty())
                <div class="chips">
                    @foreach($chips as $chip)<span><i>✓</i>{{ $chip->text }}</span>@endforeach
                </div>
            @endif
        </div>
        <div class="shoe">
            @if($heroSlides->isNotEmpty())
                <div class="car" data-arpl-car data-autoplay="4500">
                    <div class="car__track" data-arpl-track>
                        @foreach($heroSlides as $i => $src)
                            <a class="car__item" href="{{ $src }}" data-arpl-zoom="hero">
                                <img src="{{ $src }}" alt="{{ $productName }}" @if($i === 0) fetchpriority="high" @else loading="lazy" @endif>
                            </a>
                        @endforeach
                    </div>
                    <div class="car__dots" data-arpl-dots></div>
                </div>
            @else
                {{-- Drawn loafer — shown until a real product photo is picked. --}}
                <svg viewBox="0 0 400 220" role="img" aria-label="{{ $productName }}">
                    <ellipse cx="200" cy="196" rx="170" ry="9" fill="#0d2418"/>
                    <path d="M28 160 C28 120 60 96 110 92 C150 88 175 70 215 66 C270 62 330 84 366 124 C380 140 380 162 366 166 L44 172 C32 172 28 168 28 160Z" fill="#6b3f22"/>
                    <path d="M28 160 C28 120 60 96 110 92 C150 88 175 70 215 66 C270 62 330 84 366 124 C380 140 380 162 366 166 L44 172 C32 172 28 168 28 160Z" fill="url(#arpl-g)"/>
                    <path d="M118 92 C150 90 170 80 200 76 C240 72 270 82 292 98 C250 108 190 112 140 112Z" fill="#2a170c"/>
                    <path d="M150 112 C190 118 240 112 292 98 L300 112 C250 130 190 134 146 126Z" fill="{{ $brass }}"/>
                    <rect x="190" y="104" width="46" height="9" rx="4" fill="#12301f" opacity=".35"/>
                    <path d="M30 168 L372 160 L372 176 C372 184 364 186 354 186 L48 188 C34 188 30 180 30 168Z" fill="#1a0f08"/>
                    <path d="M60 172 L350 166" stroke="{{ $brass }}" stroke-width="2" stroke-dasharray="6 5" opacity=".7"/>
                    <defs><linearGradient id="arpl-g" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff" stop-opacity=".18"/><stop offset="1" stop-color="#000" stop-opacity=".25"/></linearGradient></defs>
                </svg>
            @endif
            @if(trim($data->hero->image_caption ?? '') !== '')<span class="tag">{{ $data->hero->image_caption }}</span>@endif
        </div>
    </div>
</header>

@if($painItems->isNotEmpty())
    <section class="pain">
        <div class="w">
            <h2>{{ $data->pain->title ?? '' }}</h2>
            @if(trim($data->pain->lead ?? '') !== '')<p class="lead">{{ $data->pain->lead }}</p>@endif
            <ul>
                @foreach($painItems as $item)<li>{{ $item->text }}</li>@endforeach
            </ul>
            @if(trim($data->pain->fix ?? '') !== '')<div class="fix">{{ $data->pain->fix }}</div>@endif
        </div>
    </section>
@endif

@if($features->isNotEmpty())
    <section>
        <div class="w">
            <h2>{{ $data->features->title ?? '' }}</h2>
            @if(trim($data->features->lead ?? '') !== '')<p class="lead">{{ $data->features->lead }}</p>@endif
            <div class="g3">
                @foreach($features as $item)
                    <div class="c"><h3>{{ $item->title }}</h3>@if(trim($item->desc ?? '') !== '')<p>{{ $item->desc }}</p>@endif</div>
                @endforeach
            </div>
        </div>
    </section>
@endif

{{-- Photo gallery: 3 per view on desktop, 2x3 grid per slide on phones; tap to zoom. --}}
@if($galleryImages->isNotEmpty())
    <section style="padding-top:0">
        <div class="w">
            @if(trim($data->gallery->title ?? '') !== '')<h2>{{ $data->gallery->title }}</h2>@endif
            @if(trim($data->gallery->lead ?? '') !== '')<p class="lead">{{ $data->gallery->lead }}</p>@endif
            <div class="car car--grid" data-arpl-car data-autoplay="3500" style="--rows:{{ $galleryRows }}">
                <div class="car__track" data-arpl-track>
                    @foreach($galleryImages as $item)
                        <a class="car__item" href="{{ $item->image }}" data-arpl-zoom="gallery">
                            <img src="{{ $item->image }}" alt="{{ trim($item->caption ?? '') ?: $productName }}" loading="lazy">
                        </a>
                    @endforeach
                </div>
                <div class="car__dots" data-arpl-dots></div>
            </div>
        </div>
    </section>
@endif

{{-- Size chart is one admin-uploaded image (tap to zoom); the section stays hidden without it. --}}
@if($sizeChartImage !== '')
    <section style="padding-top:0">
        <div class="w">
            <h2>{{ $data->size_chart->title ?? '' }}</h2>
            @if(trim($data->size_chart->lead ?? '') !== '')<p class="lead">{{ $data->size_chart->lead }}</p>@endif
            <a class="szc" href="{{ $sizeChartImage }}" data-arpl-zoom="size">
                <img src="{{ $sizeChartImage }}" alt="{{ trim($data->size_chart->title ?? '') ?: 'সাইজ চার্ট' }}" loading="lazy">
            </a>
            @if(trim($data->size_chart->note ?? '') !== '')<p class="note" style="text-align:left;margin-top:10px">{{ $data->size_chart->note }}</p>@endif
        </div>
    </section>
@endif

{{-- Real review screenshots uploaded by the admin: 3 per view on desktop, 2 on phones, auto-slide, tap to zoom. Hidden until there are some. --}}
@if($reviews->isNotEmpty())
    <section style="background:var(--card);border-block:1px solid var(--line)">
        <div class="w">
            <h2>{{ $data->reviews->title ?? '' }}</h2>
            @if(trim($data->reviews->lead ?? '') !== '')<p class="lead">{{ $data->reviews->lead }}</p>@endif
            <div class="car car--rev" data-arpl-car data-autoplay="3500">
                <div class="car__track" data-arpl-track>
                    @foreach($reviews as $i => $item)
                        <a class="car__item" href="{{ $item->image }}" data-arpl-zoom="reviews">
                            <img src="{{ $item->image }}" alt="{{ trim($item->caption ?? '') ?: 'গ্রাহকের রিভিউ ' . $bn($i + 1) }}" loading="lazy">
                        </a>
                    @endforeach
                </div>
                <div class="car__dots" data-arpl-dots></div>
            </div>
        </div>
    </section>
@endif

<section class="offer" id="order">
    <div class="w">
        <div>
            <h2>{{ $data->offer->title ?? '' }}</h2>
            @if(trim($data->offer->lead ?? '') !== '')<p class="lead">{{ $data->offer->lead }}</p>@endif
            @if($showCountdown)
                <div class="cd" aria-label="অফার শেষ হতে বাকি">
                    <div><b data-arpl-h>০০</b><span>ঘণ্টা</span></div>
                    <div><b data-arpl-m>০০</b><span>মিনিট</span></div>
                    <div><b data-arpl-s>০০</b><span>সেকেন্ড</span></div>
                </div>
            @endif
            @if($offerPoints->isNotEmpty())
                <ul class="list">
                    @foreach($offerPoints as $item)<li>{{ $item->text }}</li>@endforeach
                </ul>
            @endif
        </div>

        <form data-arpl-form novalidate>
            @if(trim($order->form_title ?? '') !== '')<h3>{{ $order->form_title }}</h3>@endif
            <label>আপনার নাম<input name="fullname" required autocomplete="name" placeholder="পূর্ণ নাম"></label>
            <label>মোবাইল নম্বর<input name="phone" required inputmode="numeric" autocomplete="tel" placeholder="01XXXXXXXXX" pattern="01[0-9]{9}" title="১১ সংখ্যার মোবাইল নম্বর, 01 দিয়ে শুরু"></label>
            <label>সম্পূর্ণ ঠিকানা<input name="address" required autocomplete="street-address" placeholder="বাসা/রোড, থানা, জেলা"></label>
            @if($colors->isNotEmpty())
                <label>রঙ<select name="color">@foreach($colors as $c)<option>{{ $c }}</option>@endforeach</select></label>
            @endif
            @if($sizes->isNotEmpty())
                <label>সাইজ<select name="size">@foreach($sizes as $s)<option @selected($s === $defaultSize)>{{ $s }}</option>@endforeach</select></label>
            @endif
            <label>ডেলিভারি এলাকা
                <select name="delivery">
                    @foreach($delivery as $i => $d)<option value="{{ $i }}">{{ $d['label'] }} ({{ $money($d['charge']) }})</option>@endforeach
                </select>
            </label>
            <div class="sum">
                <div><span>দাম</span><span>{{ $money($price) }}</span></div>
                <div><span>ডেলিভারি চার্জ</span><span data-arpl-dc>{{ $money($delivery[0]['charge']) }}</span></div>
                <div class="t"><span>মোট (ক্যাশ অন ডেলিভারি)</span><span data-arpl-tt>{{ $money($price + $delivery[0]['charge']) }}</span></div>
            </div>
            @if($waNumber !== '')
                <button type="submit" class="btn">{{ $order->button_text ?? 'অর্ডার কনফার্ম করুন' }}</button>
                @if(trim($order->note ?? '') !== '')<p class="note">{{ $order->note }}</p>@endif
            @else
                {{-- Admin hasn't set the WhatsApp number yet — don't send orders nowhere. --}}
                <button type="button" class="btn" disabled style="opacity:.5;cursor:not-allowed">{{ $order->button_text ?? 'অর্ডার কনফার্ম করুন' }}</button>
                <p class="warn">অর্ডার নেওয়া এখনো চালু হয়নি।</p>
            @endif
        </form>
    </div>
</section>

@if($faqs->isNotEmpty())
    <section>
        <div class="w">
            <h2>{{ $data->faq->title ?? '' }}</h2>
            @if(trim($data->faq->lead ?? '') !== '')<p class="lead" style="margin-bottom:18px">{{ $data->faq->lead }}</p>@endif
            @foreach($faqs as $item)
                <details><summary>{{ $item->question }}</summary><p>{{ $item->answer ?? '' }}</p></details>
            @endforeach
            <p style="text-align:center;margin-top:30px"><a class="btn" href="#order">{{ $ctaText }}</a></p>
        </div>
    </section>
@endif

<footer>
    <b>{{ $data->footer->brand ?? '' }}</b>
    @if(trim($data->footer->phone ?? '') !== '')<br>ফোন/হোয়াটসঅ্যাপ: {{ $data->footer->phone }}@endif
    @if(trim($data->footer->copyright ?? '') !== '')<br>{{ $data->footer->copyright }}@endif
</footer>

<dialog class="lb" data-arpl-lb aria-label="ছবি">
    <img data-arpl-lb-img alt="">
    <button type="button" class="lb__close" data-arpl-lb-close aria-label="বন্ধ করুন">✕</button>
    <button type="button" class="lb__prev" data-arpl-lb-prev aria-label="আগের ছবি">‹</button>
    <button type="button" class="lb__next" data-arpl-lb-next aria-label="পরের ছবি">›</button>
    <span class="lb__count" data-arpl-lb-count></span>
</dialog>

<div class="sticky"><b>{{ $money($price) }}</b><a class="btn" href="#order">অর্ডার করুন</a></div>

<script>
(function () {
    var root = document.currentScript.closest('.arpl');
    if (!root) return;
    document.documentElement.lang = 'bn';

    var BN = '০১২৩৪৫৬৭৮৯';
    function bn(x) { return String(x).replace(/\d/g, function (d) { return BN[d]; }); }
    function money(v) { return '৳' + bn(Number(v).toLocaleString('en-US')); }

    var PRICE = @js($price);
    var DELIVERY = @js($delivery);
    var WA = @js($waNumber);
    var PRODUCT = @js($productName);

    // Countdown to local midnight (resets daily).
    var h = root.querySelector('[data-arpl-h]'), m = root.querySelector('[data-arpl-m]'), s = root.querySelector('[data-arpl-s]');
    if (h && m && s) {
        var pad = function (v) { return bn(String(v).padStart(2, '0')); };
        var tick = function () {
            var now = new Date(), end = new Date(now);
            end.setHours(23, 59, 59, 0);
            var left = Math.max(0, Math.floor((end - now) / 1000));
            h.textContent = pad(Math.floor(left / 3600));
            m.textContent = pad(Math.floor(left % 3600 / 60));
            s.textContent = pad(left % 60);
        };
        tick();
        setInterval(tick, 1000);
    }

    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var isPhone = window.matchMedia('(max-width: 760px)');

    // Carousels: scroll-snap tracks with dots and an autoplay loop that only
    // runs while on screen, pauses while touched/hovered, and is off for
    // reduced-motion users. Desktop gallery moves one image at a time; the
    // phone gallery and the hero move a whole slide.
    var lightboxOpen = false;
    root.querySelectorAll('[data-arpl-car]').forEach(function (car) {
        var track = car.querySelector('[data-arpl-track]');
        var dotsEl = car.querySelector('[data-arpl-dots]');
        var gap = function () { return parseFloat(getComputedStyle(track).columnGap) || 0; };
        var step = function () {
            var first = track.firstElementChild;
            if (!first) return track.clientWidth;
            var oneColumn = first.getBoundingClientRect().width + gap();
            var wholeSlide = car.classList.contains('car--grid') && isPhone.matches;
            return wholeSlide ? track.clientWidth + gap() : oneColumn;
        };
        var stops = function () { return Math.max(1, Math.round((track.scrollWidth - track.clientWidth) / step()) + 1); };
        var current = function () { return Math.round(track.scrollLeft / step()); };
        var go = function (i) { track.scrollTo({ left: i * step(), behavior: reduceMotion ? 'auto' : 'smooth' }); };

        var renderDots = function () {
            if (!dotsEl) return;
            var n = stops();
            dotsEl.innerHTML = '';
            dotsEl.hidden = n < 2;
            for (var i = 0; i < n; i++) {
                var b = document.createElement('button');
                b.type = 'button';
                b.setAttribute('aria-label', 'স্লাইড ' + bn(i + 1));
                b.addEventListener('click', go.bind(null, i));
                dotsEl.appendChild(b);
            }
            markDot();
        };
        var markDot = function () {
            if (!dotsEl) return;
            var at = current();
            Array.prototype.forEach.call(dotsEl.children, function (b, i) { b.classList.toggle('on', i === at); });
        };
        var dotTimer;
        track.addEventListener('scroll', function () { clearTimeout(dotTimer); dotTimer = setTimeout(markDot, 60); }, { passive: true });
        window.addEventListener('resize', renderDots);
        renderDots();

        var delay = parseInt(car.dataset.autoplay, 10);
        if (!delay || reduceMotion) return;
        var visible = false, held = false, resumeTimer;
        var hold = function () { held = true; clearTimeout(resumeTimer); };
        var release = function (after) { clearTimeout(resumeTimer); resumeTimer = setTimeout(function () { held = false; }, after); };
        car.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse') hold(); });
        car.addEventListener('pointerleave', function (e) { if (e.pointerType === 'mouse') release(0); });
        track.addEventListener('touchstart', hold, { passive: true });
        track.addEventListener('touchend', function () { release(5000); }, { passive: true });
        new IntersectionObserver(function (entries) { visible = entries[0].isIntersecting; }, { threshold: 0.4 }).observe(car);
        setInterval(function () {
            if (!visible || held || lightboxOpen || document.hidden || stops() < 2) return;
            go(current() + 1 >= stops() ? 0 : current() + 1);
        }, delay);
    });

    // Lightbox: one native <dialog> for every [data-arpl-zoom] group. Opening
    // pushes a history entry so the phone/browser Back button closes it.
    var lb = root.querySelector('[data-arpl-lb]');
    if (lb && typeof lb.showModal === 'function') {
        var lbImg = lb.querySelector('[data-arpl-lb-img]');
        var lbCount = lb.querySelector('[data-arpl-lb-count]');
        var group = [], index = 0;
        var show = function (i) {
            index = (i + group.length) % group.length;
            lbImg.src = group[index].getAttribute('href');
            lbImg.alt = (group[index].querySelector('img') || {}).alt || '';
            lbCount.textContent = group.length > 1 ? bn(index + 1) + ' / ' + bn(group.length) : '';
            lb.querySelector('[data-arpl-lb-prev]').hidden = lb.querySelector('[data-arpl-lb-next]').hidden = group.length < 2;
        };
        var open = function (name, link) {
            group = Array.prototype.slice.call(root.querySelectorAll('[data-arpl-zoom="' + name + '"]'));
            show(group.indexOf(link));
            if (!lb.open) {
                lb.showModal();
                lightboxOpen = true;
                history.pushState({ arplLightbox: true }, '');
            }
        };
        var close = function () {
            if (history.state && history.state.arplLightbox) history.back(); // popstate below closes it
            else if (lb.open) lb.close();
        };
        lb.addEventListener('close', function () { lightboxOpen = false; lbImg.removeAttribute('src'); });
        window.addEventListener('popstate', function () { if (lb.open) lb.close(); });
        lb.addEventListener('cancel', function (e) { e.preventDefault(); close(); }); // Esc
        lb.querySelector('[data-arpl-lb-close]').addEventListener('click', close);
        lb.querySelector('[data-arpl-lb-prev]').addEventListener('click', function () { show(index - 1); });
        lb.querySelector('[data-arpl-lb-next]').addEventListener('click', function () { show(index + 1); });
        var swiped = false;
        lb.addEventListener('click', function (e) {
            if (swiped) { swiped = false; return; } // a swipe isn't a backdrop click
            if (e.target === lb) close();
        });
        lb.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowLeft') show(index - 1);
            if (e.key === 'ArrowRight') show(index + 1);
        });
        var startX = null;
        lb.addEventListener('pointerdown', function (e) { startX = e.clientX; swiped = false; });
        lb.addEventListener('pointerup', function (e) {
            if (startX === null || group.length < 2) return;
            var dx = e.clientX - startX;
            startX = null;
            if (Math.abs(dx) > 50) { swiped = true; show(index + (dx < 0 ? 1 : -1)); }
        });
        root.addEventListener('click', function (e) {
            var link = e.target.closest('[data-arpl-zoom]');
            if (!link) return;
            e.preventDefault();
            open(link.dataset.arplZoom, link);
        });
    }

    var form = root.querySelector('[data-arpl-form]');
    if (!form) return;
    var deliverySel = form.elements.delivery;
    var charge = function () { var d = DELIVERY[deliverySel.value]; return d ? d.charge : 0; };
    var updateSum = function () {
        root.querySelector('[data-arpl-dc]').textContent = money(charge());
        root.querySelector('[data-arpl-tt]').textContent = money(PRICE + charge());
    };
    deliverySel.addEventListener('change', updateSum);
    updateSum();

    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        if (!WA) return;
        if (!form.checkValidity()) { form.reportValidity(); return; }
        var f = form.elements;
        var d = DELIVERY[f.delivery.value] || { label: '', charge: 0 };
        var lines = [
            'অর্ডার: ' + PRODUCT,
            'নাম: ' + f.fullname.value.trim(),
            'মোবাইল: ' + f.phone.value.trim(),
            'ঠিকানা: ' + f.address.value.trim(),
        ];
        if (f.color) lines.push('রঙ: ' + f.color.value);
        if (f.size) lines.push('সাইজ: ' + f.size.value);
        lines.push('ডেলিভারি: ' + d.label);
        lines.push('মোট: ' + money(PRICE + d.charge));
        window.location.href = 'https://wa.me/' + WA + '?text=' + encodeURIComponent(lines.join('\n'));
    });
})();
</script>
</div>
