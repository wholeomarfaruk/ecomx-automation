@php
    $input = 'w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500';
    $label = 'block text-sm font-medium text-gray-700 mb-1.5';
    $hint = 'text-xs text-gray-400 mt-1.5';
@endphp
<div>
    <div class="px-6 py-5 space-y-6">
        @unless ($canManage)
            <p class="rounded-lg bg-amber-50 border border-amber-200 px-3 py-2 text-sm text-amber-800">You can view these settings; changing them needs the <code>site_settings.manage</code> permission.</p>
        @endunless

        <label class="flex items-start gap-3 cursor-pointer">
            <input type="checkbox" wire:model="enabled" class="mt-0.5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" @disabled(! $canManage)>
            <span>
                <span class="block text-sm font-medium text-gray-800">Show the chat box on the storefront</span>
                <span class="block text-xs text-gray-400">Off by default. Appears on the Fashion theme only.</span>
            </span>
        </label>

        <div>
            <label class="{{ $label }}">Title</label>
            <input type="text" wire:model="title" class="{{ $input }}" @disabled(! $canManage)>
            @error('title') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="{{ $label }}">Greeting</label>
            <textarea wire:model="greeting" rows="2" class="{{ $input }}" @disabled(! $canManage)></textarea>
            @error('greeting') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
        </div>

        <div class="border-t border-gray-100 pt-5 space-y-4">
            <label class="flex items-start gap-3 cursor-pointer">
                <input type="checkbox" wire:model="aiEnabled" class="mt-0.5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" @disabled(! $canManage)>
                <span>
                    <span class="block text-sm font-medium text-gray-800">Answer with AI</span>
                    <span class="block text-xs text-gray-400">Off, or when AI fails: built-in answers search your products and cover delivery, order tracking and contact. With AI on, customers' chat messages are sent to the provider below.</span>
                </span>
            </label>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="{{ $label }}">API base URL</label>
                    <input type="url" wire:model="baseUrl" list="chat-box-urls" class="{{ $input }} font-mono" @disabled(! $canManage)>
                    <datalist id="chat-box-urls">
                        <option value="https://openrouter.ai/api/v1">OpenRouter (free and paid models)</option>
                        <option value="https://api.openai.com/v1">OpenAI</option>
                        <option value="https://api.groq.com/openai/v1">Groq</option>
                        <option value="https://ollama.com/v1">Ollama Cloud</option>
                    </datalist>
                    @error('baseUrl') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    <p class="{{ $hint }}">Any OpenAI-compatible API.</p>
                </div>
                <div>
                    <label class="{{ $label }}">API key</label>
                    <input type="password" wire:model="newApiKey" autocomplete="new-password"
                        placeholder="{{ $hasStoredKey ? 'Saved — type to replace' : 'Paste the key' }}" class="{{ $input }} font-mono" @disabled(! $canManage)>
                    @error('newApiKey') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    <p class="{{ $hint }}">
                        @if ($hasStoredKey) Stored encrypted.
                        @elseif ($hasKey) Using the AI Order OpenRouter key.
                        @else No key yet — the chat uses built-in answers until one is saved.
                        @endif
                    </p>
                    @if ($hasStoredKey && $canManage)
                        <label class="mt-1.5 inline-flex items-center gap-2 text-xs text-gray-500 cursor-pointer">
                            <input type="checkbox" wire:model="clearApiKey" class="rounded border-gray-300 text-red-600"> Remove the saved key
                        </label>
                    @endif
                </div>
                <div>
                    <label class="{{ $label }}">Model</label>
                    <input type="text" wire:model="model" class="{{ $input }} font-mono" @disabled(! $canManage)>
                    @error('model') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    <p class="{{ $hint }}"><code class="bg-gray-100 px-1 rounded">openrouter/free</code> costs nothing but varies in quality and speed; enter a paid model's id for steadier answers.</p>
                </div>
                <div>
                    <label class="{{ $label }}">AI replies per day</label>
                    <input type="number" min="0" wire:model="dailyLimit" class="{{ $input }}" @disabled(! $canManage)>
                    @error('dailyLimit') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    <p class="{{ $hint }}">0 = no limit. After the limit, built-in answers take over.</p>
                </div>
            </div>

            <div>
                <label class="{{ $label }}">Shop notes for the AI <span class="font-normal text-gray-400">(optional)</span></label>
                <textarea wire:model="shopNotes" rows="4" placeholder="Return policy, payment methods, size guide, current offers…" class="{{ $input }}" @disabled(! $canManage)></textarea>
                @error('shopNotes') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                <p class="{{ $hint }}">Products, prices, stock and delivery charges are added automatically. Customers may see anything written here.</p>
            </div>

            @if ($canManage)
                <button type="button" wire:click="testConnection" wire:loading.attr="disabled"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 disabled:opacity-50">Test connection</button>
                <span wire:loading wire:target="testConnection" class="text-xs text-gray-400">Working…</span>
                @if ($testResult)
                    <p class="rounded-lg border px-3 py-2 text-sm {{ $testResult['ok'] ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-red-200 bg-red-50 text-red-700' }}">{{ $testResult['details'] }}</p>
                @endif
            @endif
        </div>
    </div>

    @if ($canManage)
        <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex items-center justify-between">
            <p class="text-xs text-gray-400">Chat Box settings save separately.</p>
            <button type="button" wire:click="save" wire:loading.attr="disabled"
                class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-medium text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 transition shadow-sm disabled:opacity-50">
                Save Chat Box Settings
            </button>
        </div>
    @endif
</div>
