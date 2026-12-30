<?php

namespace App\Support\EcomxFashion\Chat;

use App\Models\Setting;
use App\OrderIntake\IntakeSettings;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Site Settings → Chat Box (settings group "chat_box"). The chat box is off
 * until an admin enables it, and AI is a separate switch: without it (or
 * without a key) the built-in answers handle the conversation.
 *
 * Any OpenAI-compatible API works (OpenRouter, OpenAI, Groq, Ollama Cloud…).
 */
class ChatSettings
{
    public const GROUP = 'chat_box';

    public const DEFAULT_BASE_URL = 'https://openrouter.ai/api/v1';

    public const DEFAULT_GREETING = 'আসসালামু আলাইকুম! 👋 কী ধরনের পোশাক খুঁজছেন? নাম লিখুন, আমি দাম ও ডিটেইলস দেখিয়ে দিচ্ছি।';

    public function enabled(): bool
    {
        return (bool) Setting::get('enabled', '0', self::GROUP);
    }

    public function aiEnabled(): bool
    {
        return (bool) Setting::get('ai_enabled', '0', self::GROUP);
    }

    public function aiAvailable(): bool
    {
        return $this->aiEnabled() && $this->apiKey() !== '';
    }

    public function title(): string
    {
        return (string) (Setting::get('title', '', self::GROUP) ?: 'Chat with us');
    }

    public function greeting(): string
    {
        return (string) (Setting::get('greeting', '', self::GROUP) ?: self::DEFAULT_GREETING);
    }

    public function baseUrl(): string
    {
        return rtrim((string) (Setting::get('base_url', '', self::GROUP) ?: self::DEFAULT_BASE_URL), '/');
    }

    public function model(): string
    {
        return (string) (Setting::get('model', '', self::GROUP) ?: 'openrouter/free');
    }

    /** Shop facts/policies (returns, payment, sizing…) the AI may rely on. */
    public function shopNotes(): string
    {
        return mb_substr((string) Setting::get('shop_notes', '', self::GROUP), 0, 3000);
    }

    /** AI replies allowed per day across the store (0 = no limit). */
    public function dailyLimit(): int
    {
        return max(0, (int) Setting::get('daily_limit', '300', self::GROUP));
    }

    public function hasStoredKey(): bool
    {
        return (string) Setting::get('api_key', '', self::GROUP) !== '';
    }

    /**
     * The chat box's own key; failing that the AI Order key, but only while
     * talking to OpenRouter — that key must never be sent to another host.
     */
    public function apiKey(): string
    {
        $stored = (string) Setting::get('api_key', '', self::GROUP);

        if ($stored !== '') {
            try {
                return Crypt::decryptString($stored);
            } catch (DecryptException) {
                return '';
            }
        }

        return $this->baseUrl() === self::DEFAULT_BASE_URL ? app(IntakeSettings::class)->apiKey() : '';
    }

    public static function storeApiKey(?string $key): void
    {
        Setting::set('api_key', $key ? Crypt::encryptString($key) : '', self::GROUP);
    }
}
