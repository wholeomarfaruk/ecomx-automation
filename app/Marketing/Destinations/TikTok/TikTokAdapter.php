<?php

namespace App\Marketing\Destinations\TikTok;

use App\Marketing\Context\MarketingContext;
use App\Marketing\Contracts\EventContract;
use App\Marketing\Contracts\FiltersMarketingEvents;
use App\Marketing\Contracts\MarketingDestinationContract;
use App\Marketing\DTOs\DestinationResult;
use App\Marketing\Events\CustomChatPurchaseEvent;
use App\Marketing\Events\PageView;
use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * TikTok Events API 2.0, web events — the server-side twin of the TikTok
 * Pixel, the way MetaAdapter is for the Meta Pixel. Independent of Meta:
 * its own credentials, payload and job (one job per destination, see
 * MarketingEventService::dispatchDestinations), so nothing here can delay
 * or fail a Meta delivery.
 */
final class TikTokAdapter implements MarketingDestinationContract, FiltersMarketingEvents
{
    private const ENDPOINT = 'https://business-api.tiktok.com/open_api/v1.3/event/track/';

    private const RETRYABLE_STATUSES = [408, 429, 500, 502, 503, 504];

    /** TikTok answers HTTP 200 with a non-zero body code on errors:
     *  40100 is its rate limit, 5xxxx its own server errors. */
    private const RETRYABLE_CODES = [40100];

    public function __construct(
        private readonly TikTokPayloadBuilder $payloadBuilder,
    ) {}

    public function key(): string
    {
        return 'tiktok';
    }

    /**
     * An order taken over chat has no website visit behind it, and a "web"
     * event must come from one; TikTok takes such orders only as offline
     * events, into a separate Offline Event Set. PageView can be switched
     * off in Site Settings → Marketing.
     */
    public function accepts(EventContract $event): bool
    {
        if ($event instanceof CustomChatPurchaseEvent) {
            return false;
        }

        return ! ($event instanceof PageView) || $this->sendsPageViews();
    }

    public function send(
        EventContract $event,
        MarketingContext $context,
    ): DestinationResult {
        // A job queued before the PageView switch was turned off.
        if (! $this->accepts($event)) {
            return DestinationResult::skipped('Event is not sent to TikTok.');
        }

        $pixelId = $this->credential('pixel_id');
        $accessToken = $this->credential('access_token');

        if (blank($pixelId) || blank($accessToken)) {
            return DestinationResult::failed(
                errorCode: 'not_configured',
                errorMessage: 'TikTok Pixel ID or Access Token is not set (Site Settings → Marketing).',
            );
        }

        $payload = [
            'event_source' => 'web',
            'event_source_id' => $pixelId,
            'data' => [$this->payloadBuilder->build($event, $context)],
        ];

        if ($testEventCode = $this->credential('test_event_code')) {
            $payload['test_event_code'] = $testEventCode;
        }

        try {
            $response = Http::withHeaders(['Access-Token' => $accessToken])
                ->acceptJson()
                ->timeout(15)
                ->post(self::ENDPOINT, $payload);
        } catch (ConnectionException $e) {
            return DestinationResult::failed(
                errorCode: 'connection_error',
                errorMessage: $e->getMessage(),
                retryable: true,
            );
        }

        $body = $response->json();
        $code = is_array($body) && isset($body['code']) ? (int) $body['code'] : null;

        if ($response->successful() && $code === 0) {
            if ($testEventCode) {
                Log::channel('marketing')->info('TikTok Events API test event accepted', [
                    'event' => $payload['data'][0]['event'] ?? $event->eventName(),
                    'event_id' => $event->eventId(),
                    'test_event_code' => $testEventCode,
                    'response' => $body,
                    'payload' => $payload,
                ]);
            }

            return DestinationResult::success(
                externalEventId: $event->eventId(),
                httpStatus: $response->status(),
            );
        }

        return DestinationResult::failed(
            httpStatus: $response->status(),
            errorCode: $code !== null ? (string) $code : (string) $response->status(),
            errorMessage: is_array($body) ? ($body['message'] ?? $response->body()) : $response->body(),
            retryable: in_array($response->status(), self::RETRYABLE_STATUSES, true)
                || in_array($code, self::RETRYABLE_CODES, true)
                || ($code !== null && $code >= 50000),
        );
    }

    /**
     * Read at send time, not boot time — a long-running queue worker would
     * otherwise keep stale credentials after an admin edits Site Settings
     * (same reasoning as MetaAdapter). Falls back to .env config.
     */
    private function credential(string $key): ?string
    {
        $value = Setting::get("tiktok_{$key}", null, 'marketing');

        return filled($value) ? (string) $value : config("services.tiktok.{$key}");
    }

    private function sendsPageViews(): bool
    {
        return (bool) Setting::get('tiktok_send_page_views', '1', 'marketing');
    }
}
