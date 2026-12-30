<div x-data x-init="$store.pageName = { name: 'Library', slug: 'frontend' }">
    <div class="bg-white rounded-xl border border-gray-200 p-6">
        <p class="text-sm text-gray-500 mb-6">
            Reusable pieces for the {{ $theme }} theme. Each theme has its own library. Placing an item makes a copy, so editing it here later doesn't change what's already on the site.
        </p>

        {{-- Types: one tab per ThemeLibrary::KINDS entry --}}
        <div class="flex flex-wrap gap-2 mb-4">
            @foreach (\App\Support\ThemeLibrary::KINDS as $key => $label)
                <button type="button" wire:key="kind-{{ $key }}" wire:click="$set('kind', '{{ $key }}')"
                    class="px-3 py-2 text-sm font-medium rounded-lg transition {{ $kind === $key ? 'bg-indigo-50 text-indigo-600' : 'text-gray-500 hover:bg-gray-50' }}">{{ $label }}</button>
            @endforeach
        </div>

        <form wire:submit.prevent="create" class="flex flex-wrap items-end gap-3 mb-6 rounded-xl border border-gray-200 bg-gray-50 p-4">
            <div>
                <label for="lib-type" class="block text-sm font-medium text-gray-700 mb-1">New item</label>
                <select id="lib-type" wire:model="newType" class="rounded-lg border-gray-300 text-sm focus:border-indigo-400 focus:ring-indigo-400">
                    <option value="">Choose a design</option>
                    @foreach ($types as $type => $label)
                        <option value="{{ $type }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="lib-name" class="block text-sm font-medium text-gray-700 mb-1">Name (optional)</label>
                <input id="lib-name" type="text" wire:model="newName" maxlength="60" placeholder="Eid Collection"
                    class="rounded-lg border-gray-300 text-sm focus:border-indigo-400 focus:ring-indigo-400">
            </div>
            <button type="submit" wire:loading.attr="disabled"
                class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition">Create &amp; edit</button>
            @error('newType') <p class="w-full text-sm text-red-600">{{ $message }}</p> @enderror
            @error('newName') <p class="w-full text-sm text-red-600">{{ $message }}</p> @enderror
        </form>

        @if (empty($items))
            <x-empty-state title="Library is empty" description="Create an item above, or use “Save to library” on a home page section." />
        @else
            <div class="divide-y divide-gray-100 rounded-xl border border-gray-200">
                @foreach ($items as $item)
                    <div wire:key="item-{{ $item['id'] }}-{{ md5($item['name']) }}" class="flex flex-wrap items-center justify-between gap-3 px-4 py-2.5 text-sm text-gray-700">
                        <div x-data="{ editing: false, name: @js($item['name']), save() { if (! this.editing) return; this.editing = false; if (this.name.trim() === '') { this.name = @js($item['name']); return; } if (this.name !== @js($item['name'])) $wire.rename(@js($item['id']), this.name) } }">
                            <button type="button" x-show="! editing" x-on:click="editing = true; $nextTick(() => $refs.name.select())" title="Click to rename" class="text-left font-medium hover:underline">{{ $item['name'] }}</button>
                            <input type="text" x-ref="name" x-show="editing" x-cloak x-model="name" maxlength="60" aria-label="Name"
                                x-on:keydown.enter.prevent="save()" x-on:keydown.escape="name = @js($item['name']); editing = false" x-on:blur="save()"
                                class="rounded-lg border-gray-300 px-2 py-1 text-sm focus:border-indigo-400 focus:ring-indigo-400">
                            <div class="text-xs text-gray-400">{{ \App\Support\ThemeLibrary::KINDS[$item['kind']] }} · {{ \App\Support\SectionKey::typeLabel($item['type']) }}</div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" wire:click="addToPage('{{ $item['id'] }}')" wire:loading.attr="disabled"
                                class="inline-flex items-center px-2.5 py-1 text-xs font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition">Add to home page</button>
                            <a href="{{ route('admin.frontend.section.edit', ['page' => 'library', 'section' => $item['id']]) }}" wire:navigate
                                class="inline-flex items-center px-2.5 py-1 text-xs font-medium text-gray-600 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 transition">Edit</a>
                            <button type="button" wire:click="delete('{{ $item['id'] }}')" wire:confirm="Delete this from the library for good? Copies already on the site are not affected."
                                class="inline-flex items-center px-2.5 py-1 text-xs font-medium text-red-600 bg-white border border-red-200 rounded-lg hover:bg-red-50 transition">Delete</button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
