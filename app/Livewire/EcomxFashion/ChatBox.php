<?php

namespace App\Livewire\EcomxFashion;

use App\Models\Product;
use App\Support\ContactInfo;
use App\Support\EcomxFashion\Chat\ChatAssistant;
use App\Support\EcomxFashion\Chat\ChatProducts;
use App\Support\EcomxFashion\Chat\ChatSettings;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Storefront sales chat, mounted by the layout only while Site Settings →
 * Chat Box is enabled. The conversation lives in the visitor's session, so
 * it survives page changes; product cards are re-read from the catalogue on
 * every render. Nothing is loaded until the visitor opens the box.
 */
class ChatBox extends Component
{
    protected const SESSION_KEY = 'ecomx_fashion_chat';

    protected const MAX_MESSAGES = 20;

    #[Locked]
    public bool $ready = false;

    /** @var list<array{role: string, text: string, products?: list<int>, links?: list<string>}> */
    #[Locked]
    public array $messages = [];

    /** Slug of the product page the visitor is on, if any. */
    #[Locked]
    public ?string $productSlug = null;

    public function mount(): void
    {
        if (request()->routeIs('ecomx-fashion.product')) {
            $this->productSlug = request()->route('slug');
        }
    }

    public function open(): void
    {
        $this->messages = session(self::SESSION_KEY, []);
        $this->ready = true;
    }

    public function ask(string $text): void
    {
        $text = mb_substr(trim($text), 0, 500);

        if ($text === '' || ! app(ChatSettings::class)->enabled()) {
            return;
        }

        $limiterKey = 'chat-box:' . request()->ip();

        if (RateLimiter::tooManyAttempts($limiterKey, 12)) {
            $this->dispatch('notify', type: 'error', message: 'একটু পরে আবার মেসেজ দিন।');

            return;
        }

        RateLimiter::hit($limiterKey, 60);

        $messages = session(self::SESSION_KEY, []);
        $messages[] = ['role' => 'user', 'text' => $text];

        $currentId = $this->productSlug
            ? Product::where('slug', $this->productSlug)->where('status', 'active')->value('id')
            : null;

        $messages[] = app(ChatAssistant::class)->reply($messages, $currentId);

        $this->messages = array_slice($messages, -self::MAX_MESSAGES);
        $this->ready = true;
        session([self::SESSION_KEY => $this->messages]);
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
        $this->messages = [];
    }

    public function render()
    {
        $settings = app(ChatSettings::class);
        $chatProducts = app(ChatProducts::class);
        $ids = collect($this->messages)->pluck('products')->flatten()->filter()->unique()->values()->all();

        return view('ecomx-fashion.livewire.chat-box', [
            'title'    => $settings->title(),
            'greeting' => $settings->greeting(),
            'cards'    => $chatProducts->byIds($ids)->map(fn (Product $p) => $chatProducts->card($p))->all(),
            'linkMap'  => array_filter([
                'track'   => ['Track order', route('ecomx-fashion.track')],
                'contact' => ($url = ContactInfo::whatsappUrl() ?? ContactInfo::messengerUrl() ?? ContactInfo::telHref()) ? ['Contact us', $url] : null,
            ]),
        ]);
    }
}
