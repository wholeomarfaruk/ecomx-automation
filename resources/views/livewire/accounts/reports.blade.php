{{-- Reports — design: Reports.dc.html --}}
@use('App\Services\Accounts\Reports', 'Engine')
@use('App\Models\SavedReport', 'Saved')
@php
    $r = $this->report;
    $dr = $this->drafts;
    $field = 'text-[14px] px-[12px] py-[9px] border border-[#d1d5db] rounded-[9px] bg-white';
    $err = 'text-[12px] text-[#b91c1c]';
    [$plainName, $plainHelp] = Engine::plain($rep);
    $when = match ($rep) {
        'daily' => $this->day()->format('j F Y') . ' · ' . \App\Support\AccountsPeriod::bnWeekday($this->day()),
        'saved' => '',
        default => $r['period'] ?? '',
    };
    $chip = fn (bool $on) => 'rounded-[8px] border px-[12px] py-[8px] text-[13px] ' . ($on ? 'border-[#4f46e5] bg-[#eef2ff] font-semibold text-[#312e81]' : 'border-[#e5e7eb] bg-white text-[#374151]');
    $dot = ['ok' => ['✓', 'bg-[#d1fae5] text-[#065f46]'], 'bad' => ['×', 'bg-[#fee2e2] text-[#991b1b]'], 'warn' => ['!', 'bg-[#fef3c7] text-[#92400e]']];
    $isBook = in_array($rep, ['cash', 'bank'], true);
    $asOf = in_array($rep, Engine::AS_OF, true);
@endphp

<div class="acc-profiles box-border flex w-full max-w-[1480px] flex-col gap-[18px]">

    <x-accounts.page-head title="রিপোর্ট · Reports" subtitle="কী জানতে চান সেটা বেছে নিন, তারপর PDF বা Excel ডাউনলোড করুন">
        <button type="button" wire:click="pick('saved')" class="rounded-[8px] border border-[#e5e7eb] bg-white px-[14px] py-[9px] text-[13px] text-[#374151]">সেভ করা রিপোর্ট · {{ $this->saved->count() }}</button>
        @if ($rep !== 'saved')
            <button type="button" wire:click="toggleSave" class="rounded-[8px] border-0 bg-[#4f46e5] px-[16px] py-[9px] text-[13px] font-semibold text-white">নিজে থেকে পাঠানোর জন্য সেভ</button>
        @endif
    </x-accounts.page-head>

    @if ($saving)
        <section class="flex flex-col gap-[14px] rounded-[14px] border-2 border-[#c7d2fe] bg-white px-[20px] py-[16px]">
            <div class="flex items-center justify-between gap-[10px]"><h2 class="m-0 text-[15px] font-bold">{{ $editId ? 'Edit' : 'Save' }}: {{ Engine::title($save['key'] ?? $rep) }}</h2><span class="text-[12px] text-[#6b7280]">{{ $editId ? 'Filter আগের মতোই থাকবে' : 'এখনকার filter সহ save হবে' }}</span></div>
            <div class="grid gap-[12px] [grid-template-columns:repeat(auto-fit,minmax(200px,1fr))]">
                <div class="flex flex-col gap-[6px]"><label for="sv-name" class="text-[13px] font-semibold">Name</label><input id="sv-name" type="text" wire:model="save.name" class="{{ $field }}">@error('save.name')<span class="{{ $err }}">{{ $message }}</span>@enderror</div>
                <div class="flex flex-col gap-[6px]"><label for="sv-sch" class="text-[13px] font-semibold">নিজে থেকে চালাও · Schedule</label><select id="sv-sch" wire:model="save.schedule" class="{{ $field }} px-[10px]">@foreach (Saved::SCHEDULES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                <div class="flex flex-col gap-[6px]"><label for="sv-to" class="text-[13px] font-semibold">কাকে পাঠাবো</label><select id="sv-to" wire:model="save.recipients" class="{{ $field }} px-[10px]">@foreach (Saved::RECIPIENTS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
            </div>
            <div class="flex flex-wrap gap-[16px] text-[13px]">
                @foreach (Saved::CHANNELS as $k => $l)
                    <label class="flex items-center gap-[6px]"><input type="checkbox" value="{{ $k }}" wire:model="save.channels" class="accent-[#4f46e5]"> {{ $l }}</label>
                @endforeach
            </div>
            <div class="flex justify-end gap-[8px]">
                @if ($editId)
                    <button type="button" wire:click="deleteSaved({{ $editId }})" wire:confirm="এই saved report মুছে ফেলবেন?" class="mr-auto rounded-[8px] border border-[#fecaca] bg-white px-[14px] py-[9px] text-[13px] text-[#b91c1c]">Delete</button>
                @endif
                <button type="button" wire:click="$set('saving', false)" class="rounded-[8px] border border-[#e5e7eb] bg-white px-[14px] py-[9px] text-[13px] text-[#374151]">Cancel</button>
                <button type="button" wire:click="saveReport" class="rounded-[8px] border-0 bg-[#4f46e5] px-[16px] py-[9px] text-[13px] font-semibold text-white">Save</button>
            </div>
        </section>
    @endif

    <div class="flex flex-wrap items-start gap-[16px]">

        {{-- Report list --}}
        <nav aria-label="Reports" class="acc-no-print flex max-w-full flex-[1_1_250px] flex-col gap-[2px] rounded-[14px] border border-[#e5e7eb] bg-white p-[12px]">
            @foreach (Engine::GROUPS as $title => $items)
                @php $more = $title === Engine::MORE; @endphp
                <div wire:key="rg-{{ $loop->index }}" class="flex flex-col gap-[2px]" @if ($more) x-data="{ open: @js(isset($items[$rep])) }" @endif>
                    @if ($more)
                        <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" class="mt-[8px] flex items-center justify-between rounded-[8px] border-0 bg-[#f9fafb] px-[10px] py-[10px] text-left text-[13px] font-semibold text-[#374151]"><span>{{ $title }}</span><span x-text="open ? '−' : '+'">+</span></button>
                    @else
                        <div class="px-[10px] pb-[4px] pt-[12px] text-[12px] font-semibold text-[#6b7280]">{{ $title }}</div>
                    @endif
                    <div class="flex flex-col gap-[2px]" @if ($more) x-show="open" x-cloak @endif>
                        @foreach ($items as $k => [$en, $label, $help])
                            <button type="button" wire:click="pick('{{ $k }}')" @class([
                                'flex flex-col rounded-[8px] border-0 px-[10px] py-[8px] text-left',
                                'bg-[#eef2ff] text-[#312e81]' => $rep === $k, 'bg-transparent text-[#374151]' => $rep !== $k,
                            ])><span class="text-[14px] font-semibold">{{ $label }}</span><span class="text-[12px] text-[#6b7280]">{{ $help }}</span></button>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>

        {{-- Report body --}}
        <section class="min-w-0 flex-[999_1_640px] overflow-hidden rounded-[14px] border border-[#e5e7eb] bg-white">
            <div class="flex flex-wrap items-center justify-between gap-[12px] border-b border-[#f0f1f4] px-[20px] py-[16px]">
                <div>
                    <h2 class="m-0 text-[18px] font-bold">{{ $plainName }} <span class="text-[13px] font-normal text-[#6b7280]">{{ Engine::title($rep) }}</span></h2>
                    <div class="mt-[2px] text-[12.5px] text-[#6b7280]">{{ \App\Support\AccountsSettings::businessName() }}{{ $when ? ' · ' . $when : '' }}</div>
                    <div class="mt-[2px] text-[12.5px] text-[#6b7280]">{{ $plainHelp }}</div>
                </div>
                @if ($rep !== 'saved' && empty($r['needsProfile']))
                    <div class="acc-no-print flex flex-wrap items-center gap-[8px]">
                        <a href="{{ $this->exportUrl('pdf') }}" target="_blank" rel="noopener" class="rounded-[8px] bg-[#4f46e5] px-[16px] py-[10px] text-[13.5px] font-semibold !text-white">PDF / প্রিন্ট</a>
                        <a href="{{ $this->exportUrl('excel') }}" class="rounded-[8px] border border-[#a7f3d0] bg-[#ecfdf5] px-[16px] py-[10px] text-[13.5px] font-semibold !text-[#065f46]">Excel ডাউনলোড</a>
                    </div>
                @endif
            </div>

            @if (! in_array($rep, ['daily', 'saved'], true))
                <div class="acc-no-print flex flex-wrap items-center gap-[8px] border-b border-[#f0f1f4] px-[20px] py-[12px]" wire:key="flt-{{ $rep }}">
                @if ($isBook && ! empty($r['accountOptions']))
                    <select wire:model.live="accountId" aria-label="Account" class="rounded-[9px] border border-[#d1d5db] bg-white py-[8px] pl-[10px] pr-[30px] text-[13px]">
                        @foreach ($r['accountOptions'] as $a)<option value="{{ $a['id'] }}" @selected($a['id'] === ($r['accountId'] ?? 0))>{{ $a['name'] }}</option>@endforeach
                    </select>
                @endif
                @if ($rep === 'party')
                    <div class="w-[220px]" wire:key="party-pick"><x-searchable-select field="profileId" :value="$profileId" :options="$this->profileOptions" placeholder="— নাম বেছে নিন —" /></div>
                @endif
                @if ($asOf)
                    <label for="rp-asof" class="text-[13px] text-[#4b5563]">কোন তারিখ পর্যন্ত</label>
                    <input id="rp-asof" type="text" readonly placeholder="YYYY-MM-DD" wire:model.live="asOf" class="flatpickr-only-date cursor-pointer bg-white rounded-[9px] border border-[#d1d5db] bg-white px-[10px] py-[7px] text-[13px]">
                @else
                    @foreach (Engine::PERIODS as $k => $l)
                        <button type="button" wire:click="$set('period', '{{ $k }}')" class="{{ $chip($period === $k) }}">{{ $l }}</button>
                    @endforeach
                    @if ($period === 'custom')
                        <input type="text" readonly placeholder="YYYY-MM-DD" wire:model.live="from" aria-label="From" class="flatpickr-only-date cursor-pointer bg-white rounded-[9px] border border-[#d1d5db] bg-white px-[10px] py-[7px] text-[13px]">
                        <input type="text" readonly placeholder="YYYY-MM-DD" wire:model.live="to" aria-label="To" class="flatpickr-only-date cursor-pointer bg-white rounded-[9px] border border-[#d1d5db] bg-white px-[10px] py-[7px] text-[13px]">
                    @endif
                @endif
                @if ($rep === 'sales')
                    <div class="flex w-full flex-wrap items-center gap-[8px]">
                        <span class="text-[13px] text-[#4b5563]">কোথা থেকে বিক্রি:</span>
                        @foreach (['' => 'সব'] + Engine::saleTypes() as $k => $l)
                            <button type="button" wire:click="$set('saleType', '{{ $k }}')" class="{{ $chip($saleType === $k) }}">{{ $l }}</button>
                        @endforeach
                    </div>
                @endif
                </div>
            @endif

            @if ($dr['count'] > 0)
                <div class="acc-no-print flex flex-wrap items-center gap-[10px] border-b border-[#fde68a] bg-[#fffbeb] px-[20px] py-[10px] text-[13px] text-[#78350f]">
                    <span>{{ $dr['count'] }}টা এন্ট্রি ({{ $money($dr['amount']) }}) এখনো পাকা (post) হয়নি, তাই এই হিসাবে নেই।</span>
                    <a href="{{ route('accounts.posting') }}" wire:navigate class="font-semibold !text-[#92400e]">দেখুন</a>
                </div>
            @endif

            {{-- ===== Daily ===== --}}
            @if ($rep === 'daily')
                @php $d = $this->daily; $cl = $this->closing; $closed = $cl && $cl->status !== 'open'; @endphp
                <div class="flex flex-wrap items-center gap-[10px] border-b border-[#f0f1f4] px-[20px] py-[16px]">
                    @php $isToday = $this->day()->isToday(); @endphp
                    <button type="button" wire:click="shiftDay(-1)" aria-label="আগের দিন" class="{{ $chip(false) }}">← আগের দিন</button>
                    <input class="flatpickr-only-date cursor-pointer bg-white rounded-[8px] border border-[#d1d5db] px-[10px] py-[8px] text-[13px]" id="dr-date" aria-label="তারিখ" type="text" readonly placeholder="YYYY-MM-DD" wire:model.live="date" data-max-date="{{ today()->toDateString() }}">
                    <button type="button" wire:click="shiftDay(1)" @disabled($isToday) aria-label="পরের দিন" class="{{ $chip(false) }} disabled:opacity-40">পরের দিন →</button>
                    <button type="button" wire:click="$set('date', '{{ today()->toDateString() }}')" class="{{ $chip($isToday) }}">আজ</button>
                    <button type="button" wire:click="$set('date', '{{ today()->subDay()->toDateString() }}')" class="{{ $chip($this->day()->isYesterday()) }}">গতকাল</button>
                    @if ($closed)
                        <span class="rounded-[6px] bg-[#d1fae5] px-[9px] py-[3px] text-[12px] font-semibold text-[#065f46]">{{ $cl->status === 'auto' ? 'নিজে থেকে বন্ধ হয়েছে' : 'হিসাব বন্ধ' }} · {{ $cl->closed_at?->format('g:i A') }}{{ $cl->closedBy ? ' · ' . $cl->closedBy->name : '' }}{{ $cl->version > 1 ? ' · v' . $cl->version : '' }}</span>
                        @if ($cl->pdf_path)<a href="{{ route('accounts.reports.closing', $cl) }}" target="_blank" class="text-[12.5px]">বন্ধ করার সময়ের কপি</a>@endif
                    @else
                        <span class="rounded-[6px] bg-[#fef3c7] px-[9px] py-[3px] text-[12px] font-semibold text-[#92400e]">হিসাব এখনো খোলা{{ $cl && $cl->reopened_at ? ' (আবার খোলা হয়েছে)' : '' }}</span>
                    @endif
                </div>

                <div wire:key="day-{{ $this->day()->toDateString() }}" wire:loading.class="opacity-50" wire:target="date,shiftDay">
                    @include('accounts.reports.daily-body', ['data' => $d, 'onPage' => true])
                </div>

                <div class="flex flex-wrap gap-[16px] px-[20px] py-[16px]">
                    <div class="flex flex-[1_1_320px] flex-col gap-[8px]">
                        <div class="text-[13.5px] font-bold text-[#374151]">দিন বন্ধ করার আগে মিলিয়ে নিন</div>
                        @foreach ($d['checklist'] as [$state, $text, $link, $route])
                            <div class="flex items-center justify-between gap-[10px] rounded-[8px] bg-[#f9fafb] px-[10px] py-[8px] text-[13px]">
                                <span class="flex items-center gap-[8px]"><span class="flex h-[18px] w-[18px] flex-none items-center justify-center rounded-full text-[11px] font-bold {{ $dot[$state][1] }}">{{ $dot[$state][0] }}</span>{{ $text }}</span>
                                <a href="{{ route($route) }}" wire:navigate class="whitespace-nowrap text-[12px]">{{ $link }}</a>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex flex-[1_1_280px] flex-col gap-[8px]">
                        <label for="dr-note" class="text-[13.5px] font-bold text-[#374151]">এই দিনের কোনো কথা লিখে রাখবেন? (না লিখলেও চলবে)</label>
                        <textarea id="dr-note" rows="4" wire:model="dayNote" @disabled($closed) placeholder="যেমন: Pathao-র টাকা কাল আসবে" class="resize-y rounded-[9px] border border-[#d1d5db] px-[12px] py-[10px] text-[13px]"></textarea>
                        <div class="flex flex-wrap justify-end gap-[8px]">
                            <button type="button" wire:click="sendToOwners" class="rounded-[8px] border border-[#e5e7eb] bg-white px-[14px] py-[9px] text-[13px] text-[#374151]">মালিককে পাঠান</button>
                            @if ($closed)
                                @if (\App\Support\AccountsAccess::can('approve'))
                                    <button type="button" wire:click="reopenDay" wire:confirm="দিনটা আবার খুলবেন? আবার বন্ধ করলে নতুন কপি সেভ হবে।" class="rounded-[8px] border border-[#e5e7eb] bg-white px-[16px] py-[9px] text-[13px] font-semibold text-[#374151]">আবার খুলুন</button>
                                @endif
                            @else
                                <button type="button" wire:click="closeDay" wire:confirm="{{ $this->day()->format('d M') }}-এর হিসাব বন্ধ করে সেভ করবেন?" class="rounded-[8px] border-0 bg-[#4f46e5] px-[16px] py-[9px] text-[13px] font-semibold text-white">দিনের হিসাব বন্ধ করুন</button>
                            @endif
                        </div>
                        <div class="text-[12px] text-[#6b7280]">বন্ধ করলে এই দিনের একটা কপি সেভ থাকবে। ভুল করলে সমস্যা নেই, আবার খোলা যায় (অনুমতি লাগবে)।</div>
                    </div>
                </div>

                <div class="border-t border-[#f0f1f4]" x-data="{ open: false }" wire:key="day-history">
                    <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" class="flex w-full items-center justify-between border-0 bg-transparent px-[20px] py-[14px] text-left text-[13.5px] font-bold text-[#374151]"><span>আগের দিনগুলোর হিসাব</span><span x-text="open ? '−' : '+'">+</span></button>
                    <div class="overflow-x-auto" x-show="open" x-cloak><table class="text-[13px]"><tbody>
                        @forelse ($this->history as $h)
                            @php $snap = (array) $h->snapshot; $tin = $snap['tiles']['in'][0] ?? 0; $tout = $snap['tiles']['out'][0] ?? 0; @endphp
                            <tr class="border-t border-[#f0f1f4]">
                                <td class="whitespace-nowrap px-[20px] py-[9px] font-semibold"><a href="#" wire:click.prevent="$set('date', '{{ $h->date->toDateString() }}')" class="!text-[#111827]">{{ $h->date->format('d M') }} · {{ \App\Support\AccountsPeriod::bnWeekday($h->date) }}</a></td>
                                <td class="px-[12px] py-[9px] text-[#047857]">+ {{ $money($tin) }}</td>
                                <td class="px-[12px] py-[9px] text-[#b91c1c]">− {{ $money($tout) }}</td>
                                <td class="px-[12px] py-[9px] text-[#6b7280]">{{ $h->status === 'auto' ? 'নিজে থেকে বন্ধ · ' . $h->closed_at?->format('g:i A') : ($h->status === 'open' ? 'আবার খোলা' : 'বন্ধ করেছেন ' . ($h->closedBy?->name ?? '—') . ' · ' . $h->closed_at?->format('g:i A')) }}{{ (float) $h->short_amount > 0 ? ' · ' . $money($h->short_amount) . ' কম' : '' }}</td>
                                <td class="px-[12px] py-[9px]">
                                    @if ((float) $h->short_amount > 0)<span class="whitespace-nowrap rounded-[6px] bg-[#fef3c7] px-[8px] py-[2px] text-[11.5px] font-semibold text-[#92400e]">কম</span>
                                    @elseif ($h->status === 'auto')<span class="whitespace-nowrap rounded-[6px] bg-[#f3f4f6] px-[8px] py-[2px] text-[11.5px] font-semibold text-[#374151]">নিজে থেকে</span>
                                    @elseif ($h->status === 'open')<span class="whitespace-nowrap rounded-[6px] bg-[#fef3c7] px-[8px] py-[2px] text-[11.5px] font-semibold text-[#92400e]">খোলা</span>
                                    @else<span class="whitespace-nowrap rounded-[6px] bg-[#d1fae5] px-[8px] py-[2px] text-[11.5px] font-semibold text-[#065f46]">বন্ধ</span>@endif
                                </td>
                                <td class="px-[20px] py-[9px] text-right">@if ($h->pdf_path)<a href="{{ route('accounts.reports.closing', $h) }}" target="_blank" class="text-[12.5px]">PDF</a>@endif</td>
                            </tr>
                        @empty
                            <tr class="border-t border-[#f0f1f4]"><td class="px-[20px] py-[14px] text-[#6b7280]">এখনো কোনো দিনের হিসাব বন্ধ করা হয়নি।</td></tr>
                        @endforelse
                    </tbody></table></div>
                </div>

            {{-- ===== Saved ===== --}}
            @elseif ($rep === 'saved')
                @php $ac = $this->archiveCounts; @endphp
                <div class="overflow-x-auto">
                    <table class="min-w-[760px] text-[13px]">
                        <thead><tr class="bg-[#f9fafb] text-left text-[11.5px] uppercase tracking-[0.04em] text-[#6b7280]"><th class="px-[20px] py-[10px] font-semibold">Saved report</th><th class="px-[12px] py-[10px] font-semibold">Schedule</th><th class="px-[12px] py-[10px] font-semibold">পাঠানো হয়</th><th class="px-[12px] py-[10px] font-semibold">Last run</th><th class="px-[20px] py-[10px] text-right"><span class="sr-only">Actions</span></th></tr></thead>
                        <tbody>
                            @forelse ($this->saved as $v)
                                @php $f = (array) $v->filters; $ch = collect((array) $v->channels)->map(fn ($c) => ['archive' => 'archive', 'email' => 'email', 'whatsapp' => 'WhatsApp', 'sms' => 'SMS summary'][$c] ?? $c)->implode(' + '); @endphp
                                <tr class="border-t border-[#f0f1f4]" wire:key="sv-{{ $v->id }}">
                                    <td class="px-[20px] py-[11px]"><div class="font-bold">{{ $v->name }}</div><div class="text-[11.5px] text-[#6b7280]">{{ Engine::title($v->report_key) }} · {{ Engine::PERIODS[$f['period'] ?? ''] ?? (($f['as_of'] ?? null) ? 'As of ' . $f['as_of'] : 'Default filter') }}{{ isset($f['source']) ? ' · ' . (Engine::saleTypes()[$f['source']] ?? $f['source']) : '' }}</div></td>
                                    <td class="px-[12px] py-[11px]"><span class="whitespace-nowrap rounded-[6px] bg-[#eef2ff] px-[8px] py-[3px] text-[12px] font-semibold text-[#3730a3]">{{ Saved::SCHEDULES[$v->schedule] ?? $v->schedule }}</span></td>
                                    <td class="px-[12px] py-[11px] text-[#374151]">{{ Saved::RECIPIENTS[$v->recipients] ?? $v->recipients }}{{ $ch ? ' · ' . $ch : '' }}</td>
                                    <td class="whitespace-nowrap px-[12px] py-[11px] text-[#6b7280]">{{ $v->last_run_at?->format('d M, g:i A') ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-[20px] py-[11px] text-right">
                                        <a href="#" wire:click.prevent="openSaved({{ $v->id }})" class="font-semibold">Open</a><span class="text-[#d1d5db]"> · </span>
                                        <a href="#" wire:click.prevent="runNow({{ $v->id }})">Run now</a><span class="text-[#d1d5db]"> · </span>
                                        <a href="#" wire:click.prevent="editSaved({{ $v->id }})">Edit</a>
                                    </td>
                                </tr>
                            @empty
                                <tr class="border-t border-[#f0f1f4]"><td colspan="5" class="px-[20px] py-[30px] text-center text-[#6b7280]">কোনো report save করা নেই। যেকোনো report খুলে "নিজে থেকে পাঠানোর জন্য সেভ" চাপুন।</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-[10px] border-t border-[#f0f1f4] px-[20px] py-[14px] text-[13px]">
                    <span class="text-[#4b5563]"><b>PDF archive</b> · {{ $ac['total'] }}টা saved copy (daily {{ $ac['daily'] }}, monthly {{ $ac['monthly'] }}, other {{ $ac['other'] }})</span>
                    <a href="#" wire:click.prevent="$set('showArchive', true)" class="font-semibold">Open archive</a>
                </div>

            {{-- ===== Everything else ===== --}}
            @elseif ($r)
                @if (! empty($r['needsProfile']))
                    <div class="flex flex-col items-center gap-[10px] px-[20px] py-[48px] text-center text-[#6b7280]">
                        <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20V10"></path><path d="M10 20V4"></path><path d="M16 20v-7"></path><path d="M21 20H3"></path></svg>
                        <div class="font-semibold text-[#374151]">একজনের পুরো খাতা</div>
                        <div class="max-w-[420px] text-[13px]">{{ $r['note'] }}</div>
                    </div>
                @else
                    @include('accounts.reports.table', ['r' => $r])
                @endif
            @endif
        </section>
    </div>

    @if ($showArchive)
        <x-accounts.modal title="PDF archive" close="$set('showArchive', false)">
            <div class="max-h-[60vh] overflow-y-auto">
                <table class="text-[13px]"><tbody>
                    @forelse ($this->archives as $a)
                        <tr class="border-t border-[#f0f1f4] first:border-t-0">
                            <td class="py-[8px] pr-[8px]"><div class="font-semibold">{{ $a->title }}</div><div class="text-[11.5px] text-[#6b7280]">{{ ucfirst($a->kind) }} · {{ $a->created_at->format('d M Y, g:i A') }}</div></td>
                            <td class="py-[8px] text-right"><a href="{{ route('accounts.reports.archive', $a) }}" target="_blank" class="text-[12.5px] font-semibold">Open</a></td>
                        </tr>
                    @empty
                        <tr><td class="py-[14px] text-center text-[#6b7280]">Archive খালি।</td></tr>
                    @endforelse
                </tbody></table>
            </div>
            <x-slot:footer>
                <button type="button" wire:click="$set('showArchive', false)" class="rounded-[9px] border border-[#e5e7eb] bg-white px-[16px] py-[10px] text-[14px] text-[#374151]">Close</button>
            </x-slot:footer>
        </x-accounts.modal>
    @endif
</div>
