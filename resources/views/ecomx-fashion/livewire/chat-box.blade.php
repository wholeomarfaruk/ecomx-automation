<div class="chat" x-data="{
    open: false,
    text: '',
    pending: null,
    failed: false,
    async toggle() {
        this.open = ! this.open;
        if (this.open && ! this.$wire.ready) await this.$wire.open();
        if (this.open) this.scroll();
    },
    async submit(message) {
        message = (message ?? this.text).trim();
        if (! message || this.pending) return;
        this.pending = message;
        this.text = '';
        this.failed = false;
        this.scroll();
        try {
            await this.$wire.ask(message);
        } catch (e) {
            this.failed = true;
            this.text = message;
        }
        this.pending = null;
        this.scroll();
    },
    order(productId, variantId) {
        window.Livewire.dispatch('add-to-cart', { productId, variantId: variantId ? Number(variantId) : null, qty: 1, checkout: true });
    },
    scroll() {
        this.$nextTick(() => { this.$refs.log.scrollTop = this.$refs.log.scrollHeight; });
    },
}" @keydown.escape.window="open = false">
    <section class="chat__panel" x-show="open" x-cloak x-transition role="dialog" aria-label="{{ $title }}">
        <header class="chat__head">
            <span>{{ $title }}</span>
            <span style="display:flex;gap:6px">
                @if($messages !== [])
                    <button type="button" wire:click="clear" class="chat__head-btn">Clear</button>
                @endif
                <button type="button" @click="open = false" class="chat__head-btn" aria-label="Close chat">✕</button>
            </span>
        </header>

        <div class="chat__log" x-ref="log" aria-live="polite">
            <div class="chat__msg chat__msg--assistant">{{ $greeting }}</div>

            @foreach($messages as $i => $m)
                <div wire:key="chat-{{ $i }}-{{ md5($m['text']) }}" class="chat__row">
                    <div class="chat__msg chat__msg--{{ $m['role'] }}">{!! nl2br(e($m['text'])) !!}</div>

                    @foreach($m['products'] ?? [] as $id)
                        @continue(! isset($cards[$id]))
                        @php $card = $cards[$id]; @endphp
                        <div class="chat__card" x-data="{ variant: '{{ count($card['variants']) === 1 ? array_key_first($card['variants']) : '' }}' }">
                            @if($card['img'])
                                <a href="{{ $card['url'] }}"><img src="{{ $card['img'] }}" alt="{{ $card['name'] }}" loading="lazy" class="chat__card-img"></a>
                            @endif
                            <div class="chat__card-body">
                                <a href="{{ $card['url'] }}" class="chat__card-name">{{ $card['name'] }}</a>
                                <div>
                                    <strong>৳{{ number_format($card['sale'] ?? $card['price']) }}</strong>
                                    @if($card['sale'] !== null)<span class="price--old">৳{{ number_format($card['price']) }}</span>@endif
                                </div>
                                @if($card['can_add'])
                                    @if(count($card['variants']) > 1)
                                        <select x-model="variant" class="chat__select" aria-label="Choose an option">
                                            <option value="">Choose an option</option>
                                            @foreach($card['variants'] as $variantId => $label)
                                                <option value="{{ $variantId }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    @endif
                                    <button type="button" class="chat__order" @click="order({{ $card['id'] }}, variant)"
                                        @if(count($card['variants']) > 1) :disabled="! variant" @endif>Order now</button>
                                @elseif($card['in_stock'])
                                    <a href="{{ $card['url'] }}" class="chat__order">View details</a>
                                @else
                                    <span class="chat__out">Out of stock</span>
                                @endif
                            </div>
                        </div>
                    @endforeach

                    @foreach($m['links'] ?? [] as $link)
                        @isset($linkMap[$link])
                            <a href="{{ $linkMap[$link][1] }}" class="chat__chip">{{ $linkMap[$link][0] }}</a>
                        @endisset
                    @endforeach
                </div>
            @endforeach

            <template x-if="pending">
                <div class="chat__row">
                    <div class="chat__msg chat__msg--user" x-text="pending"></div>
                    <div class="chat__msg chat__msg--assistant chat__typing" aria-label="Typing"><i></i><i></i><i></i></div>
                </div>
            </template>
            <p x-show="failed" x-cloak class="chat__error">মেসেজটি পাঠানো যায়নি। আবার চেষ্টা করুন।</p>

            @if($messages === [])
                <div class="chat__chips" x-show="! pending">
                    @foreach(['নতুন কালেকশন দেখান', 'ডেলিভারি চার্জ কত?', 'আমার অর্ডার ট্র্যাক করব'] as $suggestion)
                        <button type="button" class="chat__chip" @click="submit($el.textContent)">{{ $suggestion }}</button>
                    @endforeach
                </div>
            @endif
        </div>

        <form class="chat__form" @submit.prevent="submit()">
            <input type="text" x-model="text" maxlength="500" placeholder="মেসেজ লিখুন…" aria-label="Message" autocomplete="off">
            <button type="submit" :disabled="!! pending || ! text.trim()" aria-label="Send">➤</button>
        </form>
    </section>

    <button type="button" class="chat__launcher" @click="toggle()" :aria-expanded="open" aria-label="{{ $title }}">
        <x-icon name="message-circle" :size="24" />
    </button>
</div>
