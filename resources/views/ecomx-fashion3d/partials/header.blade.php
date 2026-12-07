{{-- Main nav — top-level links, each with an optional one-level dropdown
     (an item's 'children'; an expandable group in the mobile drawer).
     Items come from App\Support\EcomxFashion3d\MenuRegistry ('main-nav'/'topbar'
     menus, admin-editable at /admin/frontend/menus) — the same list now
     drives both the desktop nav below and the mobile drawer further down,
     so there's a single source instead of two hand-maintained copies. --}}
@php
    $nav = \App\Support\EcomxFashion3d\MenuRegistry::items('main-nav');
    $topbarLinks = \App\Support\EcomxFashion3d\MenuRegistry::items('topbar');

    $active = $active ?? '';

    // Symbol/mark logo (Admin > Site Settings > General > Branding). Falls
    // back to the theme's bundled mark whenever site_logo_symbol isn't set,
    // or points at a File row that's missing/deleted/has no image — never
    // let a bad setting break the header.
    $brandMarkUrl = null;
    try {
        if ($logoSymbolId = \App\Models\Setting::get('site_logo_symbol')) {
            $brandMarkUrl = file_path($logoSymbolId);
        }
    } catch (\Throwable $e) {
        $brandMarkUrl = null;
    }
    // No symbol logo set → fall back to the site favicon, else no mark at all
    // (never another store's bundled logo).
    if (! $brandMarkUrl) {
        try {
            $brandMarkUrl = ($faviconId = \App\Models\Setting::get('site_favicon')) ? file_path($faviconId) : null;
        } catch (\Throwable $e) {
            $brandMarkUrl = null;
        }
    }
    $brandWordmark = \App\Support\EcomxFashion3d\Brand::wordmark();
    $siteName = \App\Support\EcomxFashion3d\Brand::name();

    // Full (horizontal) logo — Admin > Site Settings > Branding > "Logo
    // (Normal)". When set it replaces the mark + wordmark entirely; when
    // unset (or its file is gone) the header keeps the mark + text above.
    $brandLogoUrl = null;
    try {
        if ($logoId = \App\Models\Setting::get('site_logo')) {
            $brandLogoUrl = file_path($logoId);
        }
    } catch (\Throwable $e) {
        $brandLogoUrl = null;
    }

    // Matches a nav item's stored url (path + query string, e.g.
    // "/shop?cat[]=women") against the current request — path must match,
    // and every query param the item's url specifies must also be present
    // (as an array-inclusive match) in the current request's query string.
    // Replaces the old hardcoded 'key'-based match now that nav items come
    // from MenuRegistry (plain url strings, not route-name+params tuples) —
    // same visual result (New In active only with no cat/offer filter,
    // Women/Men/Flash Sale active only when their own filter is set) without
    // hardcoding each label's matching rule by hand.
    $isNavActive = function (array $item) {
        $parts = parse_url($item['url']);
        $path = $parts['path'] ?? '';

        if (! request()->is(ltrim($path, '/') ?: '/')) {
            return false;
        }

        parse_str($parts['query'] ?? '', $itemQuery);

        foreach ($itemQuery as $key => $value) {
            $current = request()->query($key);

            if (is_array($value)) {
                if (! is_array($current) || array_diff($value, $current) !== []) {
                    return false;
                }
            } elseif ((string) $current !== (string) $value) {
                return false;
            }
        }

        // An item with no query params (e.g. "New In" -> /shop) only counts
        // as active when the request also has none of the filter params this
        // nav manages — otherwise "New In" would stay highlighted while
        // "Women"/"Flash Sale" are also legitimately active on ?cat[]=women.
        if ($itemQuery === [] && (request()->query('cat') || request()->query('offer'))) {
            return false;
        }

        return true;
    };

    // A parent counts as active when it or any of its sub-items is.
    $isNavTreeActive = fn (array $item) => $isNavActive($item)
        || collect($item['children'] ?? [])->contains(fn ($child) => $isNavActive($child));
@endphp

<div x-data="{ mega:null, drawer:false }" @keydown.escape.window="drawer=false;mega=null">
    <div class="topbar">
        <div class="topbar__inner">
            <span>bKash, Nagad &amp; COD accepted</span>
            <div class="topbar__links">
                @foreach ($topbarLinks as $link)
                    <a href="{{ $link['url'] }}"{!! $link['new_tab'] ? ' target="_blank" rel="noopener"' : '' !!}>{{ $link['label'] }}</a>
                @endforeach
            </div>
        </div>
    </div>

    <header class="header" @mouseleave="mega=null">
        <div class="header__inner">
            <button class="icon-btn header__hamburger" style="background:none;border:none" @click="drawer=true" aria-label="Menu">☰</button>

            <a href="{{ route('ecomx-fashion3d.home') }}" class="brand" @mouseenter="mega=null">
                @if($brandLogoUrl)
                    <img src="{{ $brandLogoUrl }}" alt="{{ $siteName }}" class="brand__logo" height="42">
                @else
                    @if($brandMarkUrl)
                        <img src="{{ $brandMarkUrl }}" alt="{{ $siteName }}" class="brand__mark">
                    @endif
                    <span class="brand__text">
                        <span class="brand__name">{{ $brandWordmark['name'] }}</span>
                        @if($brandWordmark['sub'])
                            <span class="brand__sub" aria-hidden="true">@foreach($brandWordmark['sub'] as $ch)<span>{{ $ch }}</span>@endforeach</span>
                        @endif
                    </span>
                @endif
            </a>

            <nav class="nav" aria-label="Main">
                @foreach($nav as $n)
                    @if(! empty($n['children']))
                        <div class="nav__item" x-data="{ open:false }" @mouseenter="open=true;mega=null" @mouseleave="open=false" @focusin="open=true" @focusout="$el.contains($event.relatedTarget) || (open=false)" @keydown.escape="open=false">
                            <a href="{{ $n['url'] }}"{!! $n['new_tab'] ? ' target="_blank" rel="noopener"' : '' !!} class="nav__link {{ $isNavTreeActive($n) ? 'is-active' : '' }}" aria-haspopup="true" :aria-expanded="open">
                                {{ $n['label'] }}<span class="nav__caret" aria-hidden="true">▾</span>
                            </a>
                            <div class="dropdown nav__dropdown" x-show="open" x-cloak>
                                @foreach($n['children'] as $c)
                                    <a href="{{ $c['url'] }}"{!! $c['new_tab'] ? ' target="_blank" rel="noopener"' : '' !!} class="dropdown__link {{ $isNavActive($c) ? 'is-active' : '' }}">{{ $c['label'] }}</a>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="nav__item">
                            <a href="{{ $n['url'] }}"{!! $n['new_tab'] ? ' target="_blank" rel="noopener"' : '' !!} class="nav__link  {{ $isNavActive($n) ? 'is-active' : '' }}" @mouseenter="mega=null">
                                {{ $n['label'] }}
                                @if(str_contains(mb_strtolower($n['label']), 'flash sale'))<span class="nav__badge">⚡HOT</span>@endif
                            </a>
                        </div>
                    @endif
                @endforeach
            </nav>

            <div class="header__actions" @mouseenter="mega=null">
                <div class="search">
                    <input type="search" placeholder="Search" aria-label="Search" @click.stop="$store.ui.searchOpen=true" readonly>
                    <button class="icon-btn" aria-label="Search" @click.stop="$store.ui.searchOpen=true"><x-fashion3d::icon name="search" /></button>
                </div>
                <button class="icon-btn" @click="$store.ui.supportOpen=true" aria-label="Support"><x-fashion3d::icon name="phone" /></button>
                @php $initialWishlistCount = \App\Models\WishlistItem::forDevice(request()->attributes->get('device'))->count(); @endphp
                <button class="icon-btn" style="position:relative" x-data x-init="$store.ui.wishlistCount = {{ $initialWishlistCount }}" @click="$store.ui.wishlistOpen=true" aria-label="Wishlist">
                    <x-fashion3d::icon name="heart" />
                    <span class="cart-badge" x-text="$store.ui.wishlist" x-show="$store.ui.wishlist > 0"></span>
                </button>
                @php
                    $cartDevice = request()->attributes->get('device');
                    $initialCartCount = $cartDevice
                        ? (int) (\App\Models\Cart::where('customer_id', null)->where('device_id', $cartDevice->id)->first()?->items()->sum('quantity') ?? 0)
                        : 0;
                @endphp
                <button class="icon-btn" style="position:relative" x-data x-init="$store.ui.cartCount = {{ $initialCartCount }}" @click="$store.ui.cartOpen=true" aria-label="Cart">
                    <x-fashion3d::icon name="cart" />
                    <span class="cart-badge" x-text="$store.ui.cart" x-show="$store.ui.cart > 0"></span>
                </button>
                @auth
                    @php
                        $authUser = auth()->user();
                        $authAvatarUrl = null;
                        try {
                            $authAvatarUrl = $authUser->avatar_id ? file_path($authUser->avatar_id) : null;
                        } catch (\Throwable $e) {
                            $authAvatarUrl = null;
                        }
                        $authInitial = strtoupper(mb_substr(trim($authUser->name) ?: '?', 0, 1));
                    @endphp
                    <div class="dropdown-wrap" x-data="{ open: false }" style="position:relative">
                        <button class="account-trigger" @click="open=!open" aria-label="Account" aria-haspopup="true" :aria-expanded="open">
                            @if ($authAvatarUrl)
                                <img src="{{ $authAvatarUrl }}" alt="{{ $authUser->name }}" class="account-trigger__avatar">
                            @else
                                <span class="account-trigger__initial">{{ $authInitial }}</span>
                            @endif
                            <span class="account-trigger__chevron"><x-fashion3d::icon name="chevron-down" /></span>
                        </button>
                        <div class="dropdown" x-show="open" x-cloak @click.outside="open=false" x-transition style="right:0;left:auto">
                            <div style="padding:10px 12px;border-bottom:1px solid rgba(var(--pri-rgb),.08);margin-bottom:4px">
                                <p style="font-size:13px;font-weight:600;color:var(--pri);margin:0">{{ auth()->user()->name }}</p>
                                @if(auth()->user()->phone)
                                    <p style="font-size:11.5px;color:rgba(var(--pri-rgb),.5);margin:2px 0 0">{{ auth()->user()->phone }}</p>
                                @endif
                            </div>
                            <a href="{{ route('ecomx-fashion3d.track') }}" class="dropdown__link" wire:navigate>My Orders</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown__link" style="width:100%;text-align:left;border:none;background:none;cursor:pointer;font-family:inherit">Logout</button>
                            </form>
                        </div>
                    </div>
                @else
                    <button class="icon-btn" @click="$store.ui.authOpen=true" aria-label="Account"><x-fashion3d::icon name="user" /></button>
                @endauth
            </div>
        </div>

    </header>

    {{-- Mobile drawer --}}
    <template x-if="drawer">
        <div class="overlay" @click.self="drawer=false">
            <div class="drawer">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
                    <span style="display:flex;align-items:center;gap:10px">
                        @if($brandLogoUrl)
                            <img src="{{ $brandLogoUrl }}" alt="{{ $siteName }}" class="brand__logo" height="42">
                        @else
                            @if($brandMarkUrl)
                                <img src="{{ $brandMarkUrl }}" alt="{{ $siteName }}" class="brand__mark">
                            @endif
                            <span class="brand__name">{{ $siteName }}</span>
                        @endif
                    </span>
                    <button class="modal__close" @click="drawer=false" aria-label="Close">✕</button>
                </div>
                @foreach($nav as $n)
                    @if(! empty($n['children']))
                        {{-- Parent label still links to its own page; the chevron opens its sub-items. --}}
                        <div class="drawer__group" x-data="{ open: @js($isNavTreeActive($n)) }" :class="open && 'is-open'">
                            <div class="drawer__link drawer__link--parent">
                                <a href="{{ $n['url'] }}"{!! $n['new_tab'] ? ' target="_blank" rel="noopener"' : '' !!}>{{ $n['label'] }}</a>
                                <button type="button" class="drawer__toggle" :class="open && 'is-open'" @click="open=!open" :aria-expanded="open" aria-label="Show {{ $n['label'] }} categories">▾</button>
                            </div>
                            <div class="drawer__sub" x-show="open" x-collapse x-cloak>
                                @foreach($n['children'] as $c)
                                    <a href="{{ $c['url'] }}"{!! $c['new_tab'] ? ' target="_blank" rel="noopener"' : '' !!} class="drawer__sublink">{{ $c['label'] }}</a>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <a href="{{ $n['url'] }}"{!! $n['new_tab'] ? ' target="_blank" rel="noopener"' : '' !!} class="drawer__link"><span>{{ $n['label'] }}</span><span style="color:rgba(var(--pri-rgb),.35)">→</span></a>
                    @endif
                @endforeach
                <a href="{{ route('ecomx-fashion3d.reviews') }}" style="margin-top:18px;font-size:13.5px;color:var(--ac2)">Customer Reviews ★ 4.8</a>
                <div style="margin-top:20px;display:flex;flex-direction:column;gap:12px;border-top:1px solid rgba(var(--pri-rgb),.07);padding-top:18px">
                    @foreach ($topbarLinks as $link)
                        <a href="{{ $link['url'] }}"{!! $link['new_tab'] ? ' target="_blank" rel="noopener"' : '' !!} style="font-size:13.5px">{{ $link['label'] }}</a>
                    @endforeach
                </div>
            </div>
        </div>
    </template>
</div>
