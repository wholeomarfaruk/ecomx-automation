@php
    // Footer text + payment badges: Admin > Frontend > Footer > footer > Edit
    // (SectionSchema 'footer'). Any field left empty keeps the default below.
    $fc = \App\Support\EcomxFashion3d\PageSectionConfigRegistry::find('footer', 'footer') ?? [];
    $ft = fn (string $key, string $default) => (is_string($fc[$key] ?? null) && trim($fc[$key]) !== '') ? trim($fc[$key]) : $default;

    // Column links: Admin-editable menus, see App\Support\EcomxFashion3d\MenuRegistry.
    $footerColumns = [
        [$ft('shopTitle', 'Shop'), \App\Support\EcomxFashion3d\MenuRegistry::items('footer-shop')],
        [$ft('aboutTitle', 'About'), \App\Support\EcomxFashion3d\MenuRegistry::items('footer-about')],
        [$ft('helpTitle', 'Help'), \App\Support\EcomxFashion3d\MenuRegistry::items('footer-help')],
    ];

    // Uploaded badge logos; none yet → the text chips.
    $paymentBadges = collect(is_array($fc['paymentBadges'] ?? null) ? $fc['paymentBadges'] : [])
        ->filter(fn ($b) => is_array($b) && ! empty($b['url']))
        ->values();

    // Same full logo as the header (Admin > Site Settings > Branding >
    // "Logo (Normal)") — the brand column sits on the light page background.
    // Unset or missing file → the text wordmark below.
    $footerLogoUrl = null;
    try {
        if ($logoId = \App\Models\Setting::get('site_logo')) {
            $footerLogoUrl = file_path($logoId);
        }
    } catch (\Throwable $e) {
        $footerLogoUrl = null;
    }
    $footerSiteName = \App\Support\EcomxFashion3d\Brand::name();
    $footerCopyright = $ft('copyright', $footerSiteName . ' · ' . \App\Support\EcomxFashion3d\Brand::domain());
@endphp
<footer class="footer">
    <div class="container">
        <div class="newsletter" x-data="{ email:'', sent:false }">
            <div style="max-width:440px">
                <p class="kicker" style="color:var(--ac3)">{{ $ft('newsletterKicker', 'The ' . $footerSiteName . ' Letter') }}</p>
                <h3>{{ $ft('newsletterHeading', 'Rarely in your inbox. Always worth opening.') }}</h3>
                <p style="color:rgba(var(--sec-rgb),.65);font-size:13.5px;margin:10px 0 0">{{ $ft('newsletterText', 'New collections, private previews and styling notes — twice a month, nothing more.') }}</p>
            </div>
            <form @submit.prevent="sent=true" style="display:flex;gap:10px;flex-wrap:wrap;flex:1;min-width:280px;max-width:480px">
                <input type="email" x-model="email" required placeholder="Email address" aria-label="Email address"
                    style="flex:1;min-width:200px;padding:14px 18px;border-radius:10px;border:1px solid rgba(var(--sec-rgb),.25);background:rgba(var(--sec-rgb),.06);color:var(--sec);font-size:13.5px;outline:none">
                <button type="submit" class="btn btn--accent" x-text="sent ? 'Subscribed ✓' : 'Subscribe'"></button>
            </form>
        </div>

        <div class="footer__cols">
            <div style="min-width:200px">
                @if($footerLogoUrl)
                    <a href="{{ route('ecomx-fashion3d.home') }}" style="display:inline-block;margin-bottom:14px">
                        <img src="{{ $footerLogoUrl }}" alt="{{ $footerSiteName }}" class="footer__logo" height="46">
                    </a>
                @else
                    @php($footerMark = \App\Support\EcomxFashion3d\Brand::wordmark())
                    <p class="brand__name" style="margin-bottom:12px">{{ $footerMark['name'] }}@if($footerMark['sub']) <span style="color:var(--ac2)">{{ implode('', $footerMark['sub']) }}</span>@endif</p>
                @endif
                <p class="muted" style="font-size:12.5px;line-height:1.7;max-width:240px">{{ $ft('about', 'Considered clothing, made rarely and made well. Designed in Dhaka, Bangladesh.') }}</p>
            </div>
            @foreach ($footerColumns as [$title, $links])
                <div style="display:flex;flex-direction:column;gap:11px">
                    <span class="kicker" style="color:rgba(var(--pri-rgb),.45)">{{ $title }}</span>
                    @foreach ($links as $link)
                        <a href="{{ $link['url'] }}"{!! $link['new_tab'] ? ' target="_blank" rel="noopener"' : '' !!} style="font-size:13px;color:rgba(var(--pri-rgb),.72)">{{ $link['label'] }}</a>
                    @endforeach
                </div>
            @endforeach
        </div>

        <div class="footer__bottom">
            <span class="muted" style="font-size:12px">© {{ date('Y') }} {{ $footerCopyright }}</span>
            <div class="pay-badges" role="list" aria-label="Payment methods">
                @if($paymentBadges->isNotEmpty())
                    @foreach($paymentBadges as $badge)
                        @if(! empty($badge['link']))
                            <a href="{{ $badge['link'] }}" class="pay-badge" role="listitem" target="_blank" rel="noopener"><img src="{{ $badge['url'] }}" alt="Payment method" height="26" loading="lazy" decoding="async"></a>
                        @else
                            <span class="pay-badge" role="listitem"><img src="{{ $badge['url'] }}" alt="Payment method" height="26" loading="lazy" decoding="async"></span>
                        @endif
                    @endforeach
                @else
                    @foreach(['BKASH','NAGAD','VISA','MC','COD'] as $p)<span class="pay-chip" role="listitem">{{ $p }}</span>@endforeach
                @endif
            </div>
        </div>
    </div>
</footer>
