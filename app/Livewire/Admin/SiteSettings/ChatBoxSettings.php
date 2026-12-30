<?php

namespace App\Livewire\Admin\SiteSettings;

use App\Models\Setting;
use App\Support\EcomxFashion\Chat\ChatLlmClient;
use App\Support\EcomxFashion\Chat\ChatSettings;
use Livewire\Component;
use RuntimeException;

/** Site Settings → Chat Box: the Fashion theme's storefront chat, and its optional AI connection. */
class ChatBoxSettings extends Component
{
    public bool $enabled = false;
    public string $title = '';
    public string $greeting = '';

    public bool $aiEnabled = false;
    public string $baseUrl = '';
    public string $model = '';
    public string $dailyLimit = '300';
    public string $shopNotes = '';

    /** A new key to save — never filled with the stored one. */
    public string $newApiKey = '';
    public bool $clearApiKey = false;

    public ?array $testResult = null;

    public function mount(): void
    {
        $s = app(ChatSettings::class);

        $this->enabled = $s->enabled();
        $this->title = $s->title();
        $this->greeting = $s->greeting();
        $this->aiEnabled = $s->aiEnabled();
        $this->baseUrl = $s->baseUrl();
        $this->model = $s->model();
        $this->dailyLimit = (string) $s->dailyLimit();
        $this->shopNotes = $s->shopNotes();
    }

    protected function canManage(): bool
    {
        $user = auth()->user();

        return (bool) ($user?->hasRole('superadmin') || $user?->can('site_settings.manage'));
    }

    protected function connectionRules(): array
    {
        return [
            'newApiKey' => 'nullable|string|max:300',
            'baseUrl'   => 'required|url:https|max:255',
            'model'     => ['required', 'string', 'max:150', 'regex:/^[\w\-.:\/~]+$/'],
        ];
    }

    public function save(): void
    {
        abort_unless($this->canManage(), 403);

        $this->validate($this->connectionRules() + [
            'title'      => 'required|string|max:60',
            'greeting'   => 'required|string|max:500',
            'dailyLimit' => 'required|integer|min:0|max:100000',
            'shopNotes'  => 'nullable|string|max:3000',
        ]);

        foreach ([
            'enabled'     => $this->enabled ? '1' : '0',
            'title'       => trim($this->title),
            'greeting'    => trim($this->greeting),
            'ai_enabled'  => $this->aiEnabled ? '1' : '0',
            'base_url'    => rtrim(trim($this->baseUrl), '/'),
            'model'       => trim($this->model),
            'daily_limit' => $this->dailyLimit,
            'shop_notes'  => trim($this->shopNotes),
        ] as $key => $value) {
            Setting::set($key, $value, ChatSettings::GROUP);
        }

        $keyChanged = $this->clearApiKey || trim($this->newApiKey) !== '';
        if ($keyChanged) {
            ChatSettings::storeApiKey($this->clearApiKey ? null : trim($this->newApiKey));
        }
        $this->newApiKey = '';
        $this->clearApiKey = false;

        activity('settings')
            ->causedBy(auth()->user())
            // Never log the key itself.
            ->withProperties(['attributes' => ['enabled' => $this->enabled, 'ai_enabled' => $this->aiEnabled, 'model' => $this->model, 'api_key_changed' => $keyChanged]])
            ->event('updated')
            ->log('Chat Box settings were updated');

        $this->dispatch('toast', ['type' => 'success', 'message' => 'Chat Box settings saved']);
    }

    /** Sends one short message using the values typed in the form (saved key when none is typed). */
    public function testConnection(): void
    {
        abort_unless($this->canManage(), 403);
        $this->validate($this->connectionRules());

        $settings = app(ChatSettings::class);
        $typedKey = trim($this->newApiKey);
        $baseUrl = rtrim(trim($this->baseUrl), '/');

        // The saved key belongs to the saved provider — don't send it to a different URL.
        if ($typedKey === '' && ($baseUrl !== $settings->baseUrl() || $settings->apiKey() === '')) {
            $this->testResult = ['ok' => false, 'details' => 'Enter the API key for this provider first.'];

            return;
        }

        try {
            $reply = app(ChatLlmClient::class)->chat(
                [['role' => 'user', 'content' => 'Reply with one short greeting in Bangla.']],
                $typedKey !== '' ? $typedKey : null, $baseUrl, trim($this->model),
            );
            $this->testResult = ['ok' => true, 'details' => 'Connected. Reply: ' . mb_substr($reply, 0, 200)];
        } catch (RuntimeException $e) {
            $this->testResult = ['ok' => false, 'details' => $e->getMessage()];
        }
    }

    public function render()
    {
        $s = app(ChatSettings::class);

        return view('livewire.admin.site-settings.chat-box-settings', [
            'canManage'    => $this->canManage(),
            'hasStoredKey' => $s->hasStoredKey(),
            'hasKey'       => $s->apiKey() !== '',
        ]);
    }
}
