@php $money = fn ($v) => abs($v) < 0.005 ? '—' : ($v < 0 ? '− ' : '') . \App\Support\Bdt::money(abs($v)); @endphp
<div x-data="{ all: false }" x-init="$store.pageName = { name: 'Chart of Accounts', slug: 'accounts-chart-of-accounts' }">

    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <h1 class="text-lg font-semibold text-gray-800">Chart of Accounts</h1>
        <div class="flex items-center gap-2">
            @if ($unused)
                <button type="button" x-on:click="all = ! all" x-bind:aria-expanded="all" class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg">
                    <span x-text="all ? 'Hide unused' : 'Show unused ({{ $unused }})'">Show unused ({{ $unused }})</span>
                </button>
            @endif
            <button wire:click="openCreateModal" type="button"
                class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 transition shadow-sm">
                + Add Account
            </button>
        </div>
    </div>

    <div class="space-y-6">
        @foreach ($groups as $type => $g)
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden" wire:key="coa-{{ $type }}">
                <div class="flex items-center justify-between px-5 py-3 border-b border-gray-100">
                    <span class="text-sm font-semibold text-gray-800">{{ $g['label'] }}</span>
                    <span class="text-sm font-semibold text-gray-800">{{ $money($g['total']) }}</span>
                </div>
                @unless (collect($g['rows'])->contains('used', true))
                    <p class="px-5 py-3 text-sm text-gray-500" x-show="! all">No entries yet</p>
                @endunless
                @foreach ($g['rows'] as $row)
                    @php
                        $usedKids = collect($row['children'])->where('used', true)->count();
                        $allKids = count($row['children']);
                    @endphp
                    <div wire:key="coa-row-{{ $row['id'] }}" x-data="{ open: false }" @if (! $row['used']) x-show="all" x-cloak @endif>
                        <div class="flex items-center justify-between px-5 py-2.5 text-sm">
                            @if ($allKids)
                                <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" class="flex items-center gap-2 text-left text-gray-800"
                                    @if (! $usedKids) x-bind:disabled="! all" @endif>
                                    {{ $row['name'] }}
                                    <span class="text-xs text-gray-500" @if (! $usedKids) x-show="all" x-cloak @endif><span x-text="all ? {{ $allKids }} : {{ $usedKids }}">{{ $usedKids }}</span> <span x-text="open ? '−' : '+'">+</span></span>
                                </button>
                            @else
                                <span class="text-gray-800">{{ $row['name'] }}</span>
                            @endif
                            <span class="text-gray-600">{{ $money($row['balance']) }}</span>
                        </div>
                        @if ($allKids)
                            <div x-show="open" x-cloak class="pb-2">
                                @if (abs($row['own']) >= 0.005)
                                    <div class="flex items-center justify-between px-5 py-1 text-sm text-gray-500"><span class="pl-6">General</span><span>{{ $money($row['own']) }}</span></div>
                                @endif
                                @foreach ($row['children'] as $child)
                                    <div wire:key="coa-row-{{ $child['id'] }}" @if (! $child['used']) x-show="all" x-cloak @endif>
                                        <div class="flex items-center justify-between px-5 py-1 text-sm text-gray-500"><span class="pl-6">{{ $child['name'] }}</span><span>{{ $money($child['balance']) }}</span></div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>

    @if ($createModal)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4" wire:click.self="$set('createModal', false)">
            <div class="bg-white rounded-2xl shadow-lg w-full max-w-md p-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">Add Account</h2>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Name</label>
                        <input type="text" wire:model="newName" class="w-full px-3 py-2 text-sm rounded-lg border border-gray-300">
                        @error('newName') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Under</label>
                        <select wire:model="newParentId" class="w-full px-3 py-2 text-sm rounded-lg border border-gray-300">
                            <option value="">Select an account</option>
                            @foreach ($groups as $g)
                                <optgroup label="{{ $g['label'] }}">
                                    @foreach ($g['rows'] as $row)
                                        <option value="{{ $row['id'] }}">{{ $row['name'] }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @error('newParentId') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Description</label>
                        <input type="text" wire:model="newDescription" class="w-full px-3 py-2 text-sm rounded-lg border border-gray-300">
                    </div>
                </div>
                <div class="flex justify-end gap-2 mt-6">
                    <button wire:click="$set('createModal', false)" type="button" class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg">Cancel</button>
                    <button wire:click="createAccount" type="button" class="px-4 py-2 text-sm text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg">Save</button>
                </div>
            </div>
        </div>
    @endif
</div>
