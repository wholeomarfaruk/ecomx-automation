<?php

namespace App\Marketing\Destinations\TikTok;

use App\Marketing\Context\MarketingContext;
use App\Marketing\Contracts\EventContract;
use App\Marketing\Events\AddToCart;
use App\Marketing\Events\InitiateCheckout;
use App\Marketing\Events\Lead;
use App\Marketing\Events\PageView;
use App\Marketing\Events\Purchase;
use App\Marketing\Events\Search;
use App\Marketing\Events\ViewContent;
use App\Marketing\Identity\IdentityResolver;
use App\Marketing\Identity\MarketingIdentity;

/**
 * One data[] item of a TikTok Events API 2.0 web event
 * (POST /open_api/v1.3/event/track/). Kept entirely apart from
 * MetaPayloadBuilder: TikTok has its own event names, field names and
 * hashing rules, and a change here must never alter what Meta receives.
 *
 *   event, event_time (unix seconds), event_id (same id the browser Pixel
 *   gets via dataLayer marketing.event_id, so TikTok deduplicates)
 *   user       → email/phone/external_id (SHA-256, lists), first_name/
 *                last_name/zip_code (SHA-256), city/state/country (plain),
 *                ip, user_agent, ttclid, ttp (plain)
 *   properties → contents[{content_id, content_name, content_category,
 *                price, quantity}], content_type, currency, value, …
 *   page       → url, referrer
 */
final class TikTokPayloadBuilder
{
    public function __construct(
        private readonly IdentityResolver $identityResolver,
    ) {}

    public function build(
        EventContract $event,
        MarketingContext $context,
    ): array {
        return $this->withoutEmpty([
            'event' => $this->eventName($event),
            'event_time' => $event->occurredAt()->getTimestamp(),
            'event_id' => $event->eventId(),
            'user' => $this->user($event, $context),
            'properties' => $this->properties($event),
            'page' => $this->withoutEmpty([
                'url' => $context->pageUrl,
                'referrer' => $context->referrer,
            ]),
        ]);
    }

    /**
     * TikTok's standard web event names. PageView is "Pageview" on TikTok;
     * Purchase is the current name of the old CompletePayment, and Lead of
     * the old SubmitForm (TikTok converts the legacy names itself).
     */
    public function eventName(EventContract $event): string
    {
        return match (true) {
            $event instanceof PageView => 'Pageview',
            default => $event->eventName(),
        };
    }

    private function user(
        EventContract $event,
        MarketingContext $context,
    ): array {
        $identity = $this->identityResolver->resolve($context, $event);

        return $this->withoutEmpty([
            // Never hashed.
            'ip' => $context->ipAddress,
            'user_agent' => $context->userAgent,
            'ttclid' => $this->ttclid($context),
            'ttp' => $context->trackingCookies[TikTokBrowserCookies::TTP] ?? null,
        ]) + $this->matchKeys($identity);
    }

    /**
     * The click id of the ad that brought this visitor: this visit's own
     * ?ttclid= first, else the one kept in the last-touch attribution
     * cookie, so a purchase a few pages (or days) after the click still
     * carries it.
     */
    private function ttclid(MarketingContext $context): ?string
    {
        return $context->trackingParameters['ttclid']
            ?? $context->attribution?->currentTouch?->ttclid
            ?? $context->attribution?->lastTouch?->ttclid;
    }

    private function matchKeys(MarketingIdentity $identity): array
    {
        $email = $this->hash($this->normalizeEmail($identity->email));
        $phone = $this->hash($this->normalizePhone($identity->phone));

        return $this->withoutEmpty([
            'email' => $email !== null ? [$email] : null,
            'phone' => $phone !== null ? [$phone] : null,
            'external_id' => array_values(array_filter(array_map(
                fn (string $id) => $this->hash(strtolower(trim($id))),
                $identity->externalIds,
            ))),

            'first_name' => $this->hash($this->normalizeName($identity->firstName)),
            'last_name' => $this->hash($this->normalizeName($identity->lastName)),
            'zip_code' => $this->hash($this->normalizeZip($identity->zip)),

            // Sent plain, per TikTok.
            'city' => $this->normalizeLocation($this->stripCitySuffix($identity->city)),
            'state' => $this->normalizeLocation($identity->state),
            'country' => $this->normalizeCountry($identity->country),
        ]);
    }

    private function hash(?string $value): ?string
    {
        return $value === null || $value === '' ? null : hash('sha256', $value);
    }

    /**
     * Placeholder addresses (user+xxxx@, guest+<phone>@) generated for
     * phone-only accounts aren't the customer's real email — never sent.
     */
    private function normalizeEmail(?string $email): ?string
    {
        $email = strtolower(trim((string) $email));

        if ($email === '' || str_starts_with($email, 'user+') || str_starts_with($email, 'guest+')) {
            return null;
        }

        return $email;
    }

    /** E.164 with the leading "+": +8801761234567. */
    private function normalizePhone(?string $phone): ?string
    {
        $digits = ltrim(preg_replace('/\D/', '', (string) $phone), '0');

        return $digits !== '' ? '+'.$digits : null;
    }

    /** Lowercase, no spaces or punctuation. Non-Latin letters are kept. */
    private function normalizeName(?string $value): ?string
    {
        return preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '', mb_strtolower(trim((string) $value))) ?: null;
    }

    private function normalizeLocation(?string $value): ?string
    {
        return $this->normalizeName($value);
    }

    /** "Dhaka Metropolitan", "Narsingdi Sadar" → the city name people use. */
    private function stripCitySuffix(?string $city): ?string
    {
        return $city !== null ? preg_replace('/\s+(metropolitan|sadar)$/iu', '', trim($city)) : null;
    }

    private function normalizeZip(?string $zip): ?string
    {
        return preg_replace('/[\s-]+/', '', strtolower(trim((string) $zip))) ?: null;
    }

    /** ISO 3166-1 alpha-2, lowercase. */
    private function normalizeCountry(?string $country): ?string
    {
        $country = strtolower(trim((string) $country));

        return preg_match('/^[a-z]{2}$/', $country) ? $country : null;
    }

    private function properties(EventContract $event): array
    {
        return match (true) {
            $event instanceof Purchase => $this->purchaseProperties($event),
            $event instanceof ViewContent, $event instanceof AddToCart => $this->contentProperties($event),
            $event instanceof InitiateCheckout => $this->checkoutProperties($event),
            $event instanceof Search => $this->searchProperties($event),
            $event instanceof Lead => $this->withoutEmpty([
                'value' => $event->value,
                'currency' => $event->currency,
            ]),
            default => [],
        };
    }

    private function purchaseProperties(Purchase $event): array
    {
        return $this->withoutEmpty([
            'value' => $event->value,
            'currency' => $event->currency,
            'order_id' => $event->orderId !== null ? (string) $event->orderId : null,
            'contents' => $this->contents($event->items),
            'content_type' => 'product',
            'num_items' => $event->items !== [] ? count($event->items) : null,
        ]);
    }

    /**
     * content_id / content_type match the catalog the same way Meta's do
     * (see CatalogItemId): a variable product's ViewContent is its item
     * group ("product_group"), everything else a single item ("product").
     */
    private function contentProperties(ViewContent|AddToCart $event): array
    {
        $id = $event->contentId !== null ? (string) $event->contentId : null;
        $quantity = $event instanceof AddToCart ? $event->quantity : 1;

        $contents = $id !== null
            ? [$this->withoutEmpty([
                'content_id' => $id,
                'content_name' => $event->contentName,
                'content_category' => $event instanceof ViewContent ? $event->contentCategory : null,
                'quantity' => $quantity,
                'price' => $event->value !== null && $quantity > 0 ? round($event->value / $quantity, 2) : null,
            ])]
            : null;

        return $this->withoutEmpty([
            'value' => $event->value,
            'currency' => $event->currency,
            'contents' => $contents,
            'content_type' => $event instanceof ViewContent ? ($event->contentType ?? 'product') : 'product',
        ]);
    }

    private function checkoutProperties(InitiateCheckout $event): array
    {
        return $this->withoutEmpty([
            'value' => $event->value,
            'currency' => $event->currency,
            'contents' => $this->contents($event->items),
            'content_type' => 'product',
            'num_items' => $event->itemCount ?? count($event->items),
        ]);
    }

    private function searchProperties(Search $event): array
    {
        return $this->withoutEmpty([
            'query' => $event->searchString,
            'search_string' => $event->searchString,
            'currency' => $event->currency,
            'contents' => $this->contents($event->items),
            'content_type' => $event->items !== [] ? 'product' : null,
        ]);
    }

    /**
     * Cart/order quantities are decimal columns ("1.000"), so they're cast.
     * A line with no catalog id (product since deleted) is left out — TikTok
     * can't match a content without its content_id.
     */
    private function contents(array $items): array
    {
        $items = array_filter($items, fn (array $item) => filled($item['item_id'] ?? null));

        return array_values(array_map(
            fn (array $item) => $this->withoutEmpty([
                'content_id' => (string) $item['item_id'],
                'content_name' => $item['item_name'] ?? $item['product_name'] ?? null,
                'quantity' => isset($item['quantity']) ? (int) round((float) $item['quantity']) : null,
                'price' => isset($item['price']) ? (float) $item['price'] : null,
            ]),
            $items,
        ));
    }

    /** Drops null, '' and [] only — a legitimate 0 stays. */
    private function withoutEmpty(array $data): array
    {
        return array_filter($data, fn ($value) => $value !== null && $value !== '' && $value !== []);
    }
}
