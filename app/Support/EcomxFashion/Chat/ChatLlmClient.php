<?php

namespace App\Support\EcomxFashion\Chat;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Minimal OpenAI-compatible chat-completions client for the storefront chat box. */
class ChatLlmClient
{
    public function __construct(protected ChatSettings $settings) {}

    /**
     * @param  list<array{role: string, content: string}>  $messages
     *
     * @throws RuntimeException with a message safe to show an admin
     */
    public function chat(array $messages, ?string $key = null, ?string $baseUrl = null, ?string $model = null): string
    {
        try {
            $response = Http::baseUrl(rtrim($baseUrl ?? $this->settings->baseUrl(), '/'))
                ->withToken($key ?? $this->settings->apiKey())
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(25)
                ->post('/chat/completions', [
                    'model'       => $model ?? $this->settings->model(),
                    'messages'    => $messages,
                    'temperature' => 0.4,
                    'max_tokens'  => 1000,
                ]);
        } catch (ConnectionException) {
            throw new RuntimeException('Could not reach the AI provider, or it timed out.');
        }

        if ($response->failed() || $response->json('error')) {
            $error = $response->json('error.message');

            throw new RuntimeException('AI provider error (' . $response->status() . '): ' . (is_string($error) ? $error : $response->reason()));
        }

        $content = $response->json('choices.0.message.content');

        if (! is_string($content) || trim($content) === '') {
            throw new RuntimeException('The AI returned an empty reply.');
        }

        return trim($content);
    }
}
