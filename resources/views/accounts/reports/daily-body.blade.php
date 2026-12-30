{{-- Daily report body (page, print and archive): শুরুতে + আসলো − গেলো = আছে,
     then who it came from / went to, then each money account. `onPage` folds
     long lists with Alpine; the print / archive copy always shows every line. --}}
@php
    $money = fn ($v) => \App\Support\Bdt::money($v);
    $m = fn ($v) => abs((float) $v) < 0.005 ? '—' : \App\Support\Bdt::money($v);
    $t = $data['tiles'];
    $rows = collect($data['rows']);
    $onPage = $onPage ?? false;
    $keep = 8;
    $flow = [
        ['', 'দিনের শুরুতে ছিল', $rows->sum('open'), 'নগদ + ব্যাংক + বিকাশ', '#f9fafb', '#111827'],
        ['+', 'টাকা আসলো', $t['in'][0], $t['in'][1], '#ecfdf5', '#047857'],
        ['−', 'টাকা গেলো', $t['out'][0], $t['out'][1], '#fef2f2', '#b91c1c'],
        ['=', $data['date']->isToday() ? 'এখন আছে' : 'দিন শেষে ছিল', $rows->sum('close'), 'নগদ + ব্যাংক + বিকাশ', '#eef2ff', '#312e81'],
    ];
    $lists = ['in' => ['কোথা থেকে টাকা আসলো', '#047857', 'এই দিনে কোনো টাকা আসেনি।'], 'out' => ['কোথায় টাকা গেলো', '#b91c1c', 'এই দিনে কোনো টাকা খরচ হয়নি।']];
@endphp
<div style="padding: 16px 20px 0; display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px">
    @foreach ($flow as [$sign, $label, $value, $sub, $bg, $color])
        <div style="background: {{ $bg }}; border-radius: 12px; padding: 14px 16px">
            <div style="font-size: 13px; color: #4b5563">{{ $label }}</div>
            <div style="font-size: 22px; font-weight: 700; color: {{ $color }}; margin-top: 2px">{{ $sign ? $sign . ' ' : '' }}{{ $money($value) }}</div>
            <div style="font-size: 12px; color: #6b7280">{{ $sub }}</div>
        </div>
    @endforeach
</div>
<div style="padding: 12px 20px 16px; display: flex; flex-wrap: wrap; gap: 6px 24px; font-size: 13.5px; color: #374151">
    <span>বিক্রি <b>{{ $money($t['sales'][0]) }}</b> <span style="color: #6b7280">({{ $t['sales'][1] }})</span></span>
    <span>নতুন বাকি <b style="color: #b45309">{{ $money($t['due'][0]) }}</b> <span style="color: #6b7280">({{ $t['due'][1] }})</span></span>
    <span>স্টক @if ($t['stock'][0] !== null)<b>{{ $t['stock'][0] }}</b> @endif<span style="color: #6b7280">({{ $t['stock'][1] }})</span></span>
</div>

<div style="display: flex; flex-wrap: wrap; border-top: 1px solid #f0f1f4">
    @foreach ($lists as $k => [$title, $color, $empty])
        @php $items = $data['moves'][$k] ?? []; $extra = count($items) - $keep; @endphp
        <div style="flex: 1 1 320px; min-width: 0; padding: 14px 20px" @if ($onPage) x-data="{ all: false }" @endif>
            <div style="display: flex; justify-content: space-between; gap: 10px; font-size: 13.5px; font-weight: 700; color: #374151; padding-bottom: 6px"><span>{{ $title }}</span><span style="color: {{ $color }}">{{ $money($t[$k][0]) }}</span></div>
            @forelse ($items as $i)
                <div @if ($onPage && $loop->index >= $keep) x-show="all" x-cloak @endif style="border-top: 1px solid #f0f1f4">
                    <div style="display: flex; justify-content: space-between; gap: 12px; padding: 8px 0; font-size: 13.5px">
                        <span style="min-width: 0; overflow-wrap: anywhere">{{ $i['name'] }}<span style="display: block; font-size: 12px; color: #6b7280">{{ implode(' · ', array_filter([$i['detail'], $i['account'], $i['ref']])) }}</span></span>
                        <span style="white-space: nowrap; font-weight: 600; color: {{ $color }}">{{ $money($i['amount']) }}</span>
                    </div>
                </div>
            @empty
                <div style="border-top: 1px solid #f0f1f4; padding: 10px 0; font-size: 13px; color: #6b7280">{{ $empty }}</div>
            @endforelse
            @if ($onPage && $extra > 0)
                <button type="button" x-on:click="all = ! all" style="border: 0; background: none; padding: 8px 0; font-size: 13px; font-weight: 600; color: #4338ca; cursor: pointer"><span x-text="all ? 'কম দেখুন' : 'আরও {{ $extra }}টা দেখুন'">আরও {{ $extra }}টা দেখুন</span></button>
            @endif
        </div>
    @endforeach
</div>

<div style="overflow-x: auto; border-top: 1px solid #f0f1f4">
    <div style="padding: 14px 20px 8px; font-size: 13.5px; font-weight: 700; color: #374151">কোথায় কত টাকা আছে</div>
    <table style="width: 100%; border-collapse: collapse; min-width: 560px; font-size: 13.5px">
        <thead><tr style="text-align: left; color: #6b7280; font-size: 12px; background: #f9fafb"><th style="padding: 10px 20px; font-weight: 600">অ্যাকাউন্ট</th><th style="padding: 10px 12px; text-align: right; font-weight: 600">শুরুতে</th><th style="padding: 10px 12px; text-align: right; font-weight: 600">ঢুকলো</th><th style="padding: 10px 12px; text-align: right; font-weight: 600">বের হলো</th><th style="padding: 10px 20px; text-align: right; font-weight: 600">দিন শেষে</th></tr></thead>
        <tbody>
            @foreach ($rows as $r)
                <tr style="border-top: 1px solid #f0f1f4"><td style="padding: 9px 20px; font-weight: 600">{{ $r['name'] }}</td><td style="padding: 9px 12px; text-align: right">{{ $money($r['open']) }}</td><td style="padding: 9px 12px; text-align: right; color: #047857">{{ $m($r['in']) }}</td><td style="padding: 9px 12px; text-align: right; color: #b91c1c">{{ $m($r['out']) }}</td><td style="padding: 9px 20px; text-align: right; font-weight: 700">{{ $money($r['close']) }}</td></tr>
            @endforeach
            <tr style="border-top: 2px solid #e5e7eb; background: #f9fafb; font-weight: 700"><td style="padding: 10px 20px">মোট</td><td style="padding: 10px 12px; text-align: right">{{ $money($rows->sum('open')) }}</td><td style="padding: 10px 12px; text-align: right; color: #047857">{{ $money($rows->sum('in')) }}</td><td style="padding: 10px 12px; text-align: right; color: #b91c1c">{{ $money($rows->sum('out')) }}</td><td style="padding: 10px 20px; text-align: right">{{ $money($rows->sum('close')) }}</td></tr>
        </tbody>
    </table>
</div>
@if ($data['transfer'] > 0)
    <div style="padding: 8px 20px 0; font-size: 12px; color: #6b7280">এর মধ্যে {{ $money($data['transfer']) }} শুধু নিজেদের এক অ্যাকাউন্ট থেকে আরেকটায় গেছে, তাই টেবিলের "ঢুকলো / বের হলো" উপরের অঙ্কের চেয়ে বেশি।</div>
@endif
