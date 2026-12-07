import Swiper from 'swiper';
import { Navigation } from 'swiper/modules';
import 'swiper/css';
import 'swiper/css/navigation';
import { Fancybox } from '@fancyapps/ui';
import '@fancyapps/ui/dist/fancybox/fancybox.css';
import { Notyf } from 'notyf';
import 'notyf/notyf.min.css';
import { flushPendingMarketingEvents, pushMarketingEvent } from './marketing/index.js';

document.addEventListener('DOMContentLoaded', flushPendingMarketingEvents);
document.addEventListener('livewire:navigated', flushPendingMarketingEvents);

// Global lightbox for every `[data-fancybox]` element on the page (product
// image/video gallery, video-gallery row, etc). Fancybox v6's bind() delegates
// from document, so elements added later by Alpine/Livewire re-renders are
// picked up automatically — no per-component re-binding needed.
Fancybox.bind('[data-fancybox]', {
    groupAll: false,
    Thumbs: { type: 'classic' },
});

// Toast notifications for Livewire's `notify` event (add-to-cart, wishlist
// toggle, stock errors, etc — dispatched from CartManager/TogglesWishlist).
// Plain library defaults — no custom colors/CSS.
const notyf = new Notyf({
    duration: 3200,
    position: { x: 'right', y: 'top' },
});

// Livewire's own JS bundle (@livewireScripts) already ships and starts Alpine.
// Importing a second `alpinejs` package here and calling Alpine.start() on it
// would create two competing Alpine instances — Livewire's wire:/$wire/x-intersect
// directives only work under Livewire's instance, so a second Alpine.start()
// silently breaks them (e.g. #[Lazy]/#[Defer] components never swap in their
// real content because $wire.__lazyLoad() is undefined on the wrong instance).
// Register onto the existing global instance via alpine:init instead.
// Storefront visitor identity cookie. The legacy website theme sets this via
// its own device-registration flow (see layouts/website.blade.php); the
// ecomx-fashion3d theme doesn't have that wired up yet, so we mint one here on
// first use — same cookie name/shape the backend already reads everywhere
// (Cart controller, WishlistDrawer Livewire component: request()->cookie('_sfdid'))
// so that registration flow can be reused here later without any renaming.
function getCookie(name) {
    return document.cookie.split(';').map((c) => c.trim()).find((c) => c.startsWith(name + '='))?.split('=')[1];
}
function ensureDeviceId() {
    let id = getCookie('_sfdid');
    if (!id) {
        id = (window.crypto?.randomUUID ? window.crypto.randomUUID() : `${Date.now()}-${Math.random().toString(16).slice(2)}`);
        document.cookie = `_sfdid=${id};path=/;max-age=${60 * 60 * 24 * 365};samesite=lax`;
    }
    return id;
}
ensureDeviceId();

// Registered at top level (not nested inside alpine:init) — livewire:init
// fires before alpine:init in the normal boot sequence, so nesting this
// there meant it was registered for an event that had already passed and
// the listener never attached (header wishlist badge silently stayed at 0).
// Alpine.store('ui') is read lazily inside the callback, not at registration
// time, since by the time a real toggle happens both events have long fired.
document.addEventListener('livewire:init', () => {
    Livewire.on('wishlist-updated', ({ count }) => {
        window.Alpine.store('ui').wishlistCount = count;
    });

    Livewire.on('notify', ({ message, type }) => {
        notyf[type === 'error' ? 'error' : 'success'](message);
    });

    // Real DB-backed cart (App\Livewire\EcomxFashion3d\CartManager, mounted once
    // in the layout) renders its own line items directly via wire:click.
    // `cart-updated` only ever touches the header badge count — every cart
    // mutation (add/remove/qty/clear) fires this, including ones that happen
    // while the drawer is already open, so it must never also open/reopen it
    // (that caused the slide-in animation to replay on remove/qty changes).
    Livewire.on('cart-updated', ({ cartcount }) => {
        window.Alpine.store('ui').cartCount = cartcount;
    });

    // `cart-open` is dispatched only by addToCart() — the one mutation that
    // should actually slide the drawer in.
    Livewire.on('cart-open', () => {
        window.Alpine.store('ui').cartOpen = true;
    });

    // Marketing events recorded mid-request by a Livewire action (e.g.
    // CartManager::addToCart) — pushed directly since there's no fresh
    // page render for the pending-events blade component to run on.
    Livewire.on('marketing-event', ({ payload }) => {
        pushMarketingEvent(payload);
    });
});

document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine;

    // Global store: cart/wishlist state + auth/support modals. Palette is a
    // fixed, site-wide setting rendered server-side (data-pal on <html> via
    // PaletteRegistry/admin "Appearance" panel) — not user-overridable here.
    Alpine.store('ui', {
        authOpen: false,
        supportOpen: false,
        cartOpen: false,
        searchOpen: false,
        wishlistOpen: false,
        // Cart line items themselves are rendered directly by the Livewire
        // component (App\Livewire\EcomxFashion3d\CartManager /
        // livewire.ecomx-fashion3d.cart-manager view) via wire:click — no
        // client-side cart array here. This store only tracks the header
        // badge count, kept in sync via the `cart-updated` event (see above).
        cartCount: 0,
        // Wishlist persistence, the "Loved Items" drawer body, and each heart
        // button's filled/empty state are all rendered server-side (Livewire
        // `wire:click="toggleWishlist(...)"` — see WishlistDrawer and the
        // App\Livewire\Concerns\TogglesWishlist trait used by every product
        // listing page). This is just the header badge count, kept in sync
        // via the `wishlist-updated` event dispatched after every toggle/remove.
        wishlistCount: 0,
        get wishlist() {
            return this.wishlistCount;
        },
        get cart() {
            return this.cartCount;
        },
    });

    // Reusable carousel behaviour (Trending, Flash sale, Related, Reviews).
    Alpine.data('carousel', (perPage = 4) => ({
        perPage,
        scrollByPage(dir) {
            const row = this.$refs.row;
            if (row) row.scrollBy({ left: dir * row.clientWidth, behavior: 'smooth' });
        },
    }));

    // PDP gallery: Swiper instance (arrows + drag/swipe) over server-rendered
    // slides (see product-gallery-buy-box.blade.php — plain @foreach, not
    // Alpine x-for, so the slide *elements* are never missing at init time).
    // The gallery container's wire:key is a hash of the current $media array
    // — when selectColor() swaps to a different colour's images, the key
    // changes and Livewire remounts this whole element fresh (destroy +
    // recreate), which naturally re-fires x-init/Swiper init against the new
    // slides. No manual Swiper slide-array surgery needed. Every slide
    // change within one gallery — drag, nav arrows, thumbnail click — ends
    // up calling Swiper's slideTo/slideNext/slidePrev, so `slideChange` is
    // the single place that reports the new index back to the server via
    // $wire.selectImage(); no separate wire:click on the thumbnails needed.
    Alpine.data('gallerySwiper', () => ({
        swiper: null,
        slideCount: 0,
        init(initialSlide) {
            // Slides are server-rendered (no x-for), so they already exist
            // in the DOM here — but this element is swapped in by a
            // Livewire #[Lazy] morph, and x-init can still fire in the same
            // synchronous tick as that swap, before the browser has actually
            // laid the element out (0 width/height). Swiper measuring a
            // zero-size container bakes garbage width/height math into
            // permanent inline styles. $nextTick waits one frame so layout
            // has actually happened before Swiper measures anything.
            this.$nextTick(() => {
                this.slideCount = this.$el.querySelectorAll('.swiper-slide').length;

                this.swiper = new Swiper(this.$el, {
                    modules: [Navigation],
                    observer: true,
                    observeParents: true,
                    navigation: {
                        nextEl: this.$el.querySelector('.swiper-button-next'),
                        prevEl: this.$el.querySelector('.swiper-button-prev'),
                    },
                    initialSlide,
                    on: {
                        slideChange: (sw) => this.$wire.selectImage(sw.activeIndex),
                    },
                });

                // Alpine's $dispatch sends detail as the raw value; Livewire's
                // dispatch() (server-side, e.g. selectColor jumping the image)
                // wraps named params as [{ index }] — normalize both shapes.
                window.addEventListener('gallery-goto', (e) => {
                    const index = typeof e.detail === 'object' ? e.detail[0]?.index : e.detail;
                    if (typeof index === 'number' && this.swiper) this.swiper.slideTo(index);
                });
            });
        },
        destroy() {
            if (this.swiper) this.swiper.destroy(true, false);
        },
    }));

    // PDP gallery thumbnails: tracks the active index purely client-side so
    // the highlighted thumbnail updates the instant Swiper slides — not
    // after the selectImage() network round trip. Stays in sync with
    // Swiper/colour-pick either way since both go through the same
    // 'gallery-goto' event this also listens for.
    Alpine.data('gallerySwiperThumbs', (initial) => ({
        active: initial,
        goto(index) {
            this.active = index;
            this.$dispatch('gallery-goto', index);
        },
        init() {
            window.addEventListener('gallery-goto', (e) => {
                const index = typeof e.detail === 'object' ? e.detail[0]?.index : e.detail;
                if (typeof index === 'number') this.active = index;
            });
        },
    }));

    // PDP buy-box: colour/size selection, variant pricing, add-to-cart/buy-now.
    // `config` carries everything the server computed (media/colors/sizes/
    // variantMatrix/basePrice/baseSale/size/productId/checkoutUrl) — see
    // product-gallery-buy-box.blade.php's `x-data="productPage({...})"`.
    Alpine.data('productPage', (config) => ({
        media: config.media,
        colors: config.colors,
        sizes: config.sizes,
        hasColors: config.hasColors,
        hasSizes: config.hasSizes,
        variantMatrix: config.variantMatrix,
        basePrice: config.basePrice,
        baseSale: config.baseSale,
        active: 0,
        color: 0,
        size: config.size,
        spot: false,
        guide: false,
        review: false,
        reviewSent: false,
        rating: 0,
        alert: false,
        added: false,
        buyingNow: false,
        pickColor(i) {
            if (!this.colors[i]) return;
            this.color = i;
            let idx = this.media.findIndex((m) => m.img === this.colors[i]?.main);
            if (idx >= 0) this.active = idx;
            if (this.size && this.sizeOutOfStock(this.size)) this.size = null;
        },
        sizeStock(sizeName) {
            let colorKey = (this.hasColors && this.colors[this.color]) ? this.colors[this.color].name : '*';
            let v = this.variantMatrix[colorKey + '|' + sizeName];
            return v ? v.stock : null;
        },
        sizeOutOfStock(sizeName) {
            let stock = this.sizeStock(sizeName);
            return stock !== null && stock <= 0;
        },
        colorOutOfStock(colorIndex) {
            let colorName = this.colors[colorIndex]?.name;
            if (!colorName) return false;
            if (!this.hasSizes) {
                let v = this.variantMatrix[colorName + '|*'];
                return v ? v.stock <= 0 : false;
            }
            return (this.sizes ?? []).every((sizeName) => {
                let v = this.variantMatrix[colorName + '|' + sizeName];
                return v ? v.stock <= 0 : false;
            });
        },
        get selectedVariant() {
            if (!this.hasColors && !this.hasSizes) return null;
            let colorKey = (this.hasColors && this.colors[this.color]) ? this.colors[this.color].name : '*';
            let sizeKey = this.hasSizes ? this.size : '*';
            if (this.hasSizes && !this.size) return null;
            return this.variantMatrix[colorKey + '|' + sizeKey] ?? null;
        },
        get currentPrice() {
            let v = this.selectedVariant;
            if (v) return v.salePrice ?? v.price;
            return this.baseSale ?? this.basePrice;
        },
        get currentComparePrice() {
            let v = this.selectedVariant;
            if (v) return v.salePrice ? v.price : null;
            return this.baseSale ? this.basePrice : null;
        },
        addToCart() {
            if (this.hasSizes && !this.size) { this.spot = true; setTimeout(() => this.spot = false, 4000); this.$refs.sizeBox.scrollIntoView({ behavior: 'smooth', block: 'center' }); return; }
            this.$dispatch('add-to-cart', { productId: config.productId });
            this.added = true;
        },
        buyNow() {
            if (this.hasSizes && !this.size) { this.spot = true; setTimeout(() => this.spot = false, 4000); this.$refs.sizeBox.scrollIntoView({ behavior: 'smooth', block: 'center' }); return; }
            this.buyingNow = true;
            let offUpdated = Livewire.on('cart-updated', () => {
                offUpdated(); offNotify();
                window.location.href = config.checkoutUrl;
            });
            let offNotify = Livewire.on('notify', (payload) => {
                if (payload.type !== 'error') return;
                offUpdated(); offNotify();
                this.buyingNow = false;
            });
            this.$dispatch('add-to-cart', { productId: config.productId });
        },
    }));

    // PDP Add to cart / Buy now: calls the layout's CartManager directly —
    // one request, instead of a buy-box round trip first whose only job was
    // to re-dispatch `add-to-cart`. data-cart carries the server-rendered
    // pick (productId/variantId/needsSize), read at click time.
    //
    // `busy` shows the "Adding…" spinner until CartManager::addToCart()
    // returns whether it added — awaited from this exact call, so cart/notify
    // events from anything else on the page (drawer edits, wishlist, product
    // cards) can't end it early. A successful Buy now stays busy while
    // CartManager redirects to checkout.
    Alpine.data('cartAction', () => ({
        busy: false,
        added: false,
        init() {
            // Back from checkout restores this page from the bfcache with
            // Buy now still mid-"Adding…" — reset it.
            window.addEventListener('pageshow', (e) => {
                if (e.persisted) this.busy = false;
            });
        },
        async send(el, checkout, qty = 1) {
            if (this.busy) return;
            this.busy = true;

            // A colour/size tap still on its way to the server (wire:loading
            // sets data-picking) — wait for its re-render, else data-cart is
            // the old pick and the wrong variant gets added.
            const waitUntil = Date.now() + 15000;
            while (el.hasAttribute('data-picking') && Date.now() < waitUntil) {
                await new Promise((resolve) => setTimeout(resolve, 50));
            }

            const cart = JSON.parse(el.dataset.cart);

            // 2+ sizes and none picked — the buy box shows its size prompt.
            if (cart.needsSize) {
                this.busy = false;
                this.$wire.addToCart();
                return;
            }

            const cartManager = Livewire.getByName('ecomx-fashion3d.cart-manager')[0];
            if (!cartManager) {
                this.busy = false;
                return;
            }

            const timeout = new Promise((resolve) => setTimeout(() => resolve(false), 15000));
            const ok = await Promise.race([
                cartManager.addToCart(cart.productId, cart.variantId, qty, checkout),
                timeout,
            ]).catch(() => false);

            if (ok === true && checkout) return;
            this.busy = false;
            this.added = ok === true;
        },
    }));

    // Floating Add to cart / Buy now bar on the product page
    // (product-gallery-buy-box.blade.php). Shown only while the main buy
    // buttons ([data-pdp-buy]) are mostly off screen — hidden once at least
    // half of them is visible. Sits above the mobile .bottom-nav when there
    // is one (its height goes to --buybar-offset), and toggles
    // body.has-buybar so the page can reserve room for it.
    Alpine.data('stickyBuyBar', () => {
        let frame = null;
        let onChange = null;

        return {
            show: false,
            init() {
                onChange = () => {
                    if (frame) return;
                    frame = requestAnimationFrame(() => {
                        frame = null;
                        this.update();
                    });
                };
                window.addEventListener('scroll', onChange, { passive: true });
                window.addEventListener('resize', onChange, { passive: true });
                this.$watch('show', (on) => document.body.classList.toggle('has-buybar', on));
                this.update();
            },
            destroy() {
                window.removeEventListener('scroll', onChange);
                window.removeEventListener('resize', onChange);
                if (frame) cancelAnimationFrame(frame);
                document.body.classList.remove('has-buybar');
            },
            update() {
                const nav = document.querySelector('.bottom-nav');
                const navH = nav ? nav.getBoundingClientRect().height : 0;
                document.documentElement.style.setProperty('--buybar-offset', navH + 'px');

                const target = document.querySelector('[data-pdp-buy]');
                if (!target) {
                    this.show = false;
                    return;
                }
                const r = target.getBoundingClientRect();
                const visible = Math.min(r.bottom, window.innerHeight - navH) - Math.max(r.top, 0);
                this.show = visible < r.height / 2;
            },
            // A size still has to be picked — cartAction asks the buy box for
            // its size prompt; bring the size picker into view so it's seen.
            revealSizes(el) {
                let needsSize = false;
                try { needsSize = JSON.parse(el.dataset.cart).needsSize; } catch (e) { return; }
                if (!needsSize) return;
                document.querySelector('[data-pdp-sizes]')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            },
        };
    });

    // 3D stage product hero (product-gallery-buy-box.blade.php). Owns the
    // rail + stage on the client so a pick is instant: the picked rail item
    // flies into the stage (FLIP from its rail rect, with a 3D turn) while the
    // old image swings out behind it, and the hero re-tints to the colour.
    // Arrows / swipe / dots turn through the current colour's images in a 3D
    // coverflow; mouse tilts the stage; a tap opens the Fancybox lightbox.
    // Picking a colour still calls $wire.selectColor() so the server-rendered
    // price / stock / sizes / cart pick stay real.
    Alpine.data('stage3d', (config) => {
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        let root = null;
        let current = null;   // the card on stage
        let showToken = 0;    // latest show() wins when picks overlap
        let tintToken = 0;
        let pointer = null;

        return {
            mode: (config.colors || []).length ? 'color' : 'media',
            colorIndex: config.selected || 0,
            slides: [],
            index: 0,
            setKey: 0,
            colorName: '',

            get railActive() {
                return this.mode === 'color' ? this.colorIndex : this.index;
            },

            init() {
                root = this.$el;
                this.slides = this.mediaFor(this.colorIndex);
                this.colorName = config.colors?.[this.colorIndex]?.name || '';
                const first = this.slides[0];
                this.applyTint(first);

                // init() runs before Alpine has walked the children, so x-ref
                // elements aren't registered yet — touch the DOM a tick later.
                this.$nextTick(() => {
                    const firstCard = this.$refs.tilt?.querySelector('.p3d__card') || null;
                    current = firstCard;
                    if (firstCard && first && !first.video) {
                        analyzeImage(first.img).then((a) => {
                            // Only the server-rendered card — a pick may have replaced it already.
                            if (a.cutout) firstCard.classList.replace('p3d__card--photo', 'p3d__card--cutout');
                        });
                    }
                });

                // Warm up the tint/cut-out read of every rail image (already
                // downloaded by the rail) so a pick doesn't wait on it.
                const warm = () => (config.rail || []).forEach((r) => r.thumb && analyzeImage(r.thumb));
                if ('requestIdleCallback' in window) requestIdleCallback(warm);
                else setTimeout(warm, 600);
                this.preloadNext();
            },

            mediaFor(colorIndex) {
                const own = this.mode === 'color' ? config.colors[colorIndex]?.media : null;
                return ((own && own.length) ? own : config.media || []).filter((m) => m && m.img);
            },

            // --- Picks ---------------------------------------------------
            pickRail(i, el) {
                // Page (not viewport) coordinates: the page may scroll back to
                // the stage below before the card flies in.
                const rect = el.querySelector('.p3d__rail-img')?.getBoundingClientRect();
                const from = rect ? { x: rect.left + window.scrollX, y: rect.top + window.scrollY, width: rect.width, height: rect.height } : null;

                if (this.mode === 'color') {
                    if (i === this.colorIndex || !config.colors[i]) return;
                    this.colorIndex = i;
                    this.colorName = config.colors[i].name;
                    this.slides = this.mediaFor(i);
                    this.index = 0;
                    this.setKey++;
                    this.show(this.slides[0], { from });
                    this.applyTint(this.slides[0]);
                    this.$wire.selectColor(i);
                } else {
                    if (i === this.index || !this.slides[i]) return;
                    this.index = i;
                    this.show(this.slides[i], { from });
                    this.applyTint(this.slides[i]);
                }

                // Phone: the rail is long — bring the stage back if it's scrolled away.
                const r = this.$refs.stage.getBoundingClientRect();
                if (r.bottom < 120) this.$refs.stage.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' });
            },

            step(dir) {
                if (this.slides.length < 2) return;
                this.goTo((this.index + dir + this.slides.length) % this.slides.length, dir);
            },

            goTo(i, dir = null) {
                if (i === this.index || !this.slides[i]) return;
                dir = dir ?? (i > this.index ? 1 : -1);
                this.index = i;
                this.show(this.slides[i], { dir });
                if (this.mode === 'media') this.applyTint(this.slides[i]);
            },

            preloadNext() {
                const next = this.slides[(this.index + 1) % (this.slides.length || 1)];
                if (next && !next.video) new Image().src = next.img;
            },

            // --- Stage cards ----------------------------------------------
            makeCard(slide) {
                const card = document.createElement('div');
                card.className = 'p3d__card';
                const float = document.createElement('div');
                float.className = 'p3d__float';
                let media;
                if (slide.video) {
                    media = document.createElement('video');
                    // muted before src, as attribute too — autoplay is only allowed muted.
                    media.muted = true;
                    media.setAttribute('muted', '');
                    media.setAttribute('playsinline', '');
                    Object.assign(media, { loop: true, autoplay: true, playsInline: true, src: slide.img });
                } else {
                    media = document.createElement('img');
                    Object.assign(media, { src: slide.img, alt: config.name || '', draggable: false });
                }
                media.className = 'p3d__media';
                float.appendChild(media);
                card.appendChild(float);
                return card;
            },

            async show(slide, { dir = 1, from = null } = {}) {
                if (!slide) return;
                const token = ++showToken;
                const card = this.makeCard(slide);

                // Wait (briefly) for the image to decode and for its cut-out
                // check, so it flies in whole and in the right frame style.
                let cutout = false;
                if (!slide.video) {
                    const img = card.querySelector('img');
                    const [a] = await Promise.all([
                        withTimeout(analyzeImage(slide.img), 700, { cutout: false }),
                        withTimeout(img.decode ? img.decode().catch(() => {}) : Promise.resolve(), 900),
                    ]);
                    cutout = a.cutout;
                }
                const tilt = this.$refs.tilt;
                if (token !== showToken || !tilt || !tilt.isConnected) return;

                card.classList.add(cutout ? 'p3d__card--cutout' : 'p3d__card--photo');
                tilt.querySelector('.p3d__empty')?.remove();
                tilt.appendChild(card);

                const old = current;
                current = card;
                if (old) this.exitCard(old, dir, !!from);
                this.enterCard(card, dir, from);
                this.preloadNext();
            },

            enterCard(card, dir, from) {
                if (reduceMotion) {
                    card.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 220, easing: 'ease-out' });
                    return;
                }
                let start;
                if (from && from.width) {
                    // FLIP: start exactly over the rail thumbnail, then fly home.
                    const box = card.getBoundingClientRect();
                    const dx = (from.x + from.width / 2) - (box.left + window.scrollX + box.width / 2);
                    const dy = (from.y + from.height / 2) - (box.top + window.scrollY + box.height / 2);
                    const s = Math.max(from.width / box.width, 0.1);
                    start = { transform: `translate3d(${dx}px, ${dy}px, 0) scale(${s}) rotateY(30deg)`, opacity: 0.9 };
                } else {
                    start = { transform: `translate3d(${dir * 62}%, 0, -280px) rotateY(${dir * -52}deg)`, opacity: 0 };
                }
                card.animate([start, { transform: 'translate3d(0, 0, 0) scale(1) rotateY(0deg)', opacity: 1 }], {
                    duration: from ? 780 : 640,
                    easing: 'cubic-bezier(.2,.75,.15,1)',
                });
            },

            exitCard(card, dir, flown) {
                card.style.pointerEvents = 'none';
                const end = flown
                    ? { transform: 'translate3d(58%, 3%, -340px) rotateY(-40deg) scale(.9)', opacity: 0 }
                    : { transform: `translate3d(${dir * -62}%, 0, -280px) rotateY(${dir * 52}deg)`, opacity: 0 };
                const anim = card.animate([{ transform: 'translate3d(0, 0, 0) rotateY(0deg)', opacity: 1 }, end], {
                    duration: reduceMotion ? 180 : 620,
                    easing: 'cubic-bezier(.45,0,.2,1)',
                    fill: 'forwards',
                });
                const remove = () => card.remove();
                anim.onfinish = remove;
                anim.oncancel = remove;
            },

            // --- Pointer: tilt, swipe, tap ---------------------------------
            setTilt(rx, ry, dragging = false) {
                const tilt = this.$refs.tilt;
                tilt.classList.toggle('is-dragging', dragging);
                tilt.style.setProperty('--rx', rx.toFixed(2) + 'deg');
                tilt.style.setProperty('--ry', ry.toFixed(2) + 'deg');
            },

            onDown(e) {
                if (e.target.closest('button')) return;
                pointer = { id: e.pointerId, x: e.clientX, y: e.clientY, type: e.pointerType };
            },

            onMove(e) {
                if (reduceMotion) return;
                if (pointer && pointer.id === e.pointerId) {
                    // Touch / pen drag: the card turns with the finger.
                    if (pointer.type !== 'mouse') {
                        const dx = e.clientX - pointer.x;
                        this.setTilt(0, Math.max(-28, Math.min(28, dx / 4)), true);
                    }
                    return;
                }
                if (e.pointerType !== 'mouse') return;
                const r = this.$refs.stage.getBoundingClientRect();
                const px = (e.clientX - r.left) / r.width - 0.5;
                const py = (e.clientY - r.top) / r.height - 0.5;
                this.setTilt(py * -10, px * 16);
            },

            onUp(e) {
                if (!pointer || pointer.id !== e.pointerId) return;
                const dx = e.clientX - pointer.x;
                const dy = e.clientY - pointer.y;
                const wasTouch = pointer.type !== 'mouse';
                pointer = null;
                if (wasTouch) this.setTilt(0, 0);

                if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy)) {
                    this.step(dx < 0 ? 1 : -1);
                } else if (Math.abs(dx) < 8 && Math.abs(dy) < 8) {
                    this.openLightbox();
                }
            },

            onCancel() {
                pointer = null;
                this.setTilt(0, 0);
            },

            onLeave(e) {
                if (e.pointerType !== 'mouse') return;
                // Button released outside the stage never reaches onUp —
                // drop the press here, or hover-tilt stays off until the next click.
                if (pointer && pointer.id === e.pointerId) pointer = null;
                this.setTilt(0, 0);
            },

            openLightbox() {
                if (!this.slides.length) return;
                Fancybox.show(
                    this.slides.map((s) => (s.video ? { src: s.img, type: 'html5video' } : { src: s.img })),
                    { startIndex: this.index, Thumbs: { type: 'classic' } },
                );
            },

            // --- Tint ------------------------------------------------------
            // From the colour's swatch when it has one, else read from the image.
            async applyTint(slide) {
                const token = ++tintToken;
                let color = this.mode === 'color' ? normalizeColor(config.colors[this.colorIndex]?.tint) : null;
                if (!color && slide && !slide.video) color = (await analyzeImage(slide.img)).tint;
                if (token !== tintToken || !color) return;

                const p = stagePalette(color);
                root.style.setProperty('--p3-hi', p.hi);
                root.style.setProperty('--p3-mid', p.mid);
                root.style.setProperty('--p3-lo', p.lo);
                root.style.setProperty('--p3-ink', p.ink);
                root.style.setProperty('--p3-btn', p.btn);
                root.style.setProperty('--p3-swatch', color);
                root.dataset.tone = p.tone;
            },
        };
    });

    // Reviews page card (livewire/reviews.blade.php): soft 3D tilt toward the
    // mouse, "Read more", and the Helpful vote. The vote flips here at once and
    // is saved by the renderless Reviews::toggleHelpful(), so voting never
    // re-sorts the list under the visitor (demo reviews only count locally).
    Alpine.data('rvCard', ({ voted, count, live, id }) => ({
        voted,
        count,
        more: false,
        tilt(e) {
            if (e.pointerType !== 'mouse' || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            const r = this.$el.getBoundingClientRect();
            const x = (e.clientX - r.left) / r.width - 0.5;
            const y = (e.clientY - r.top) / r.height - 0.5;
            this.$el.style.setProperty('--rx', (y * -6).toFixed(2) + 'deg');
            this.$el.style.setProperty('--ry', (x * 8).toFixed(2) + 'deg');
        },
        untilt() {
            this.$el.style.setProperty('--rx', '0deg');
            this.$el.style.setProperty('--ry', '0deg');
        },
        toggleHelpful() {
            this.voted = !this.voted;
            this.count = Math.max(0, this.count + (this.voted ? 1 : -1));
            if (live) this.$wire.toggleHelpful(id);
        },
    }));

    // Reviews page hero: customer photos fanned in a 3D stack that slowly
    // deals the front card to the back, and leans toward the mouse.
    Alpine.data('rvStack', (total) => {
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        // Fan positions, front (0) to back: [x%, y%, z px, rotateY, rotateZ]
        const spots = [[0, 0, 0, -10, -3], [26, -5, -130, -22, 5], [-24, 4, -210, 14, -7], [40, 8, -300, -26, 8], [-38, -7, -380, 20, -9]];
        let timer = null;

        return {
            offset: 0,
            init() {
                if (reduceMotion || total < 2) return;
                timer = setInterval(() => {
                    if (!document.hidden) this.offset = (this.offset + 1) % total;
                }, 3400);
            },
            destroy() {
                clearInterval(timer);
            },
            cardStyle(i) {
                const p = (i - this.offset + total) % total;
                const [x, y, z, ry, rz] = spots[Math.min(p, spots.length - 1)];
                return `transform: translate3d(${x}%, ${y}%, ${z}px) rotateY(${ry}deg) rotateZ(${rz}deg); z-index: ${10 - p}; opacity: ${p > 4 ? 0 : 1};`;
            },
            tilt(e) {
                if (e.pointerType !== 'mouse' || reduceMotion) return;
                const r = this.$el.getBoundingClientRect();
                this.$refs.scene.style.setProperty('--sx', (((e.clientY - r.top) / r.height - 0.5) * -10).toFixed(2) + 'deg');
                this.$refs.scene.style.setProperty('--sy', (((e.clientX - r.left) / r.width - 0.5) * 14).toFixed(2) + 'deg');
            },
            untilt() {
                this.$refs.scene.style.setProperty('--sx', '0deg');
                this.$refs.scene.style.setProperty('--sy', '0deg');
            },
        };
    });

    // Countdown timer for the flash-sale band. Always counts down to
    // 23:59:59 Bangladesh time (Asia/Dhaka, UTC+6, no DST) *today*, so it
    // reads the same real end-of-day target on every refresh instead of
    // restarting from a fixed duration — and rolls over to the next day
    // automatically once it hits zero.
    Alpine.data('countdown', () => ({
        end: 0,
        h: '00', m: '00', s: '00',
        endOfDayDhaka() {
            const DHAKA_OFFSET_MS = 6 * 3600000; // UTC+6, fixed (no DST)
            const nowDhaka = new Date(Date.now() + DHAKA_OFFSET_MS);
            const y = nowDhaka.getUTCFullYear();
            const mo = nowDhaka.getUTCMonth();
            const d = nowDhaka.getUTCDate();
            // 23:59:59 Dhaka time expressed back in real UTC millis.
            return Date.UTC(y, mo, d, 23, 59, 59, 999) - DHAKA_OFFSET_MS;
        },
        tick() {
            let left = this.end - Date.now();
            if (left <= 0) {
                this.end = this.endOfDayDhaka();
                left = this.end - Date.now();
            }
            const p = (n) => String(n).padStart(2, '0');
            this.h = p(Math.floor(left / 3600000));
            this.m = p(Math.floor(left / 60000) % 60);
            this.s = p(Math.floor(left / 1000) % 60);
        },
        init() {
            this.end = this.endOfDayDhaka();
            this.tick();
            setInterval(() => this.tick(), 1000);
        },
    }));
});

// --- 3D stage helpers (stage3d above) ---------------------------------------

function withTimeout(promise, ms, fallback) {
    return Promise.race([promise, new Promise((resolve) => setTimeout(() => resolve(fallback), ms))]);
}

// One read per image URL: is it a transparent cut-out, and what colour is it?
// Only same-origin images can be read (a cross-origin one taints the canvas)
// — anything else is treated as a normal photo with no tint of its own.
const imageReads = new Map();
function analyzeImage(url) {
    if (imageReads.has(url)) return imageReads.get(url);

    const read = new Promise((resolve) => {
        const none = { cutout: false, tint: null };
        let sameOrigin = false;
        try { sameOrigin = new URL(url, window.location.href).origin === window.location.origin; } catch (e) { /* bad url */ }
        if (!sameOrigin) return resolve(none);

        // No crossOrigin attribute: same-origin, so this shares the browser
        // cache with the <img> on the page — no second download.
        const img = new Image();
        img.onload = () => {
            try { resolve(readPixels(img)); } catch (e) { resolve(none); }
        };
        img.onerror = () => resolve(none);
        img.src = url;
    });

    imageReads.set(url, read);
    return read;
}

function readPixels(img) {
    const size = 32;
    const canvas = document.createElement('canvas');
    canvas.width = size;
    canvas.height = size;
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    ctx.drawImage(img, 0, 0, size, size);
    const data = ctx.getImageData(0, 0, size, size).data;

    // Cut-out: the four corners are (almost) fully transparent.
    const alphaAt = (x, y) => data[(y * size + x) * 4 + 3];
    const corners = [[1, 1], [size - 2, 1], [1, size - 2], [size - 2, size - 2]];
    const cutout = corners.reduce((sum, [x, y]) => sum + alphaAt(x, y), 0) / corners.length < 30;

    // Tint: average of the opaque pixels that aren't near-white / near-black
    // (the backdrop), centre weighted double. If that's almost nothing (a white
    // shirt on white), fall back to every opaque pixel.
    let r = 0, g = 0, b = 0, n = 0;
    let ar = 0, ag = 0, ab = 0, an = 0;
    for (let y = 0; y < size; y++) {
        for (let x = 0; x < size; x++) {
            const i = (y * size + x) * 4;
            if (data[i + 3] < 200) continue;
            const pr = data[i], pg = data[i + 1], pb = data[i + 2];
            ar += pr; ag += pg; ab += pb; an++;
            const max = Math.max(pr, pg, pb), min = Math.min(pr, pg, pb);
            if (min > 232 || max < 22) continue;
            const w = (x > size * 0.25 && x < size * 0.75 && y > size * 0.2 && y < size * 0.8) ? 2 : 1;
            r += pr * w; g += pg * w; b += pb * w; n += w;
        }
    }
    let tint = null;
    if (n > an * 0.06) tint = rgbToHex(r / n, g / n, b / n);
    else if (an) tint = rgbToHex(ar / an, ag / an, ab / an);

    return { cutout, tint };
}

// Any CSS colour (hex, name, rgb()) → #rrggbb, or null if it isn't one.
const colorProbe = document.createElement('canvas').getContext('2d');
function normalizeColor(value) {
    if (!value || typeof value !== 'string') return null;
    colorProbe.fillStyle = '#010203';
    colorProbe.fillStyle = value.trim();
    const out = colorProbe.fillStyle;
    if (out === '#010203' && value.trim().toLowerCase() !== '#010203') return null;
    return out.startsWith('#') ? out : null;
}

function rgbToHex(r, g, b) {
    return '#' + [r, g, b].map((v) => Math.round(Math.max(0, Math.min(255, v))).toString(16).padStart(2, '0')).join('');
}

function hexToRgb(hex) {
    const v = parseInt(hex.slice(1), 16);
    return [(v >> 16) & 255, (v >> 8) & 255, v & 255];
}

function rgbToHsl(r, g, b) {
    r /= 255; g /= 255; b /= 255;
    const max = Math.max(r, g, b), min = Math.min(r, g, b);
    const l = (max + min) / 2;
    if (max === min) return [0, 0, l];
    const d = max - min;
    const s = l > 0.5 ? d / (2 - max - min) : d / (max + min);
    let h;
    if (max === r) h = ((g - b) / d + (g < b ? 6 : 0));
    else if (max === g) h = (b - r) / d + 2;
    else h = (r - g) / d + 4;
    return [h * 60, s, l];
}

function hslToHex(h, s, l) {
    const a = s * Math.min(l, 1 - l);
    const f = (k) => {
        const n = (k + h / 30) % 12;
        return l - a * Math.max(-1, Math.min(n - 3, 9 - n, 1));
    };
    return rgbToHex(f(0) * 255, f(8) * 255, f(4) * 255);
}

function luminance(hex) {
    const [r, g, b] = hexToRgb(hex).map((v) => {
        v /= 255;
        return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4;
    });
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}

// Hero palette from one colour. A very light piece (white, cream) sits on a
// soft grey of its own hue and a very dark one on charcoal, so the product
// never vanishes into its own background; anything else keeps its colour.
function stagePalette(hex) {
    let [h, s, l] = rgbToHsl(...hexToRgb(hex));
    if (l > 0.8) { s = Math.min(s, 0.14); l = 0.72; }
    else if (l < 0.16) { s = Math.min(s, 0.12); l = 0.34; }
    else { l = Math.min(Math.max(l, 0.36), 0.6); s = Math.min(s, 0.82); }

    const mid = hslToHex(h, s, l);
    const tone = luminance(mid) > 0.4 ? 'light' : 'dark';

    return {
        hi: hslToHex(h, s * 0.9, Math.min(l + 0.16, 0.92)),
        mid,
        lo: hslToHex(h, Math.min(s * 1.05, 1), Math.max(l - 0.18, 0.1)),
        ink: tone === 'light' ? '#141414' : '#ffffff',
        btn: tone === 'light' ? '#141414' : hslToHex(h, Math.min(s * 1.1, 1), Math.max(l - 0.22, 0.12)),
        tone,
    };
}

// Scroll-reveal: adds .is-in to .reveal elements as they enter the viewport.
const revealObserver = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
        if (entry.isIntersecting) {
            entry.target.classList.add('is-in');
            revealObserver.unobserve(entry.target);
        }
    });
}, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });

function observeReveals() {
    document.querySelectorAll('.reveal:not(.is-in)').forEach((el) => revealObserver.observe(el));
}

document.addEventListener('DOMContentLoaded', observeReveals);
document.addEventListener('livewire:navigated', observeReveals);

// Catch elements added/morphed in by Livewire re-renders.
new MutationObserver(observeReveals).observe(document.body, { childList: true, subtree: true });
