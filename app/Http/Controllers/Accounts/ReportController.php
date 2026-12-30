<?php

namespace App\Http\Controllers\Accounts;

use App\Http\Controllers\Controller;
use App\Models\DayClosing;
use App\Models\ReportArchive;
use App\Services\Accounts\DailyReport;
use App\Services\Accounts\Reports;
use App\Support\AccountsAccess;
use App\Support\AccountsSettings;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Reports: print / PDF copy (the browser's "Save as PDF"), Excel (CSV
 * with a BOM so Bangla opens right) and archived copies (saved runs,
 * closed days).
 */
class ReportController extends Controller
{
    protected function filters(Request $request): array
    {
        return $request->only(['period', 'from', 'to', 'as_of', 'account_id', 'profile_id', 'source']);
    }

    protected function check(string $key): void
    {
        AccountsAccess::authorize('reports');
        $keys = collect(Reports::GROUPS)->flatMap(fn ($items) => array_keys($items))->all();
        abort_unless(in_array($key, $keys, true) && $key !== 'saved', 404);
    }

    /** The day asked for (today when missing or unreadable). */
    protected function day(Request $request): CarbonImmutable
    {
        try {
            return CarbonImmutable::parse($request->string('date')->value() ?: 'today')->startOfDay();
        } catch (Throwable) {
            return CarbonImmutable::today();
        }
    }

    public function print(Request $request, string $key, Reports $reports)
    {
        $this->check($key);

        if ($key === 'daily') {
            $data = app(DailyReport::class)->data($this->day($request));

            return view('accounts.reports.daily-print', [
                'data' => $data, 'note' => $data['closing']?->note, 'version' => $data['closing']?->version ?? 1, 'auto' => false,
                'status' => ($data['closed'] ? 'দিন বন্ধ করা হয়েছে' : 'দিন এখনো খোলা') . ' · Printed',
                'autoprint' => $request->boolean('autoprint', true),
            ]);
        }

        return view('accounts.reports.print', ['r' => $reports->build($key, $this->filters($request)), 'autoprint' => $request->boolean('autoprint', true)]);
    }

    public function export(Request $request, string $key, Reports $reports): StreamedResponse
    {
        $this->check($key);
        if ($key === 'daily') {
            return $this->exportDaily(app(DailyReport::class)->data($this->day($request)));
        }
        $r = $reports->build($key, $this->filters($request));
        $name = str($r['title'])->slug() . '-' . now()->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($r) {
            $out = fopen('php://output', 'w');
            fwrite($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            $this->putRow($out, [$r['title'], $r['period']]);
            foreach ($r['tiles'] ?? [] as $t) {
                $this->putRow($out, [$t[0], $t[1], $t[2]]);
            }
            $this->putRow($out, []);
            $sections = ! empty($r['split']) ? $r['split'] : ['' => $r['rows']];
            foreach ($sections as $title => $rows) {
                if ($title) {
                    $this->putRow($out, [$title]);
                }
                $this->putRow($out, ! empty($r['split']) ? ['Particulars', 'Amount'] : array_column($r['columns'], 0));
                foreach ($rows as $row) {
                    $this->putRow($out, array_map(fn ($c) => is_float($c) ? round($c, 2) : $c, $row['cells']));
                }
                $this->putRow($out, []);
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * One CSV row. Names and descriptions can come from customers, so text that
     * Excel would run as a formula gets a leading apostrophe; numbers don't.
     */
    protected function putRow($out, array $cells): void
    {
        fputcsv($out, array_map(
            fn ($c) => is_string($c) && ! is_numeric($c) && preg_match('/^[=+\-@\t\r]/', $c) ? "'" . $c : $c,
            $cells
        ));
    }

    /** The whole day in one sheet: summary, each account, then every line in and out. */
    protected function exportDaily(array $d): StreamedResponse
    {
        $t = $d['tiles'];
        $lines = [
            ['দিনের হিসাব', $d['date']->format('d M Y'), AccountsSettings::businessName()],
            [],
            ['দিনের শুরুতে ছিল', round($d['rows']->sum('open'), 2)],
            ['টাকা আসলো', round($t['in'][0], 2)],
            ['টাকা গেলো', round($t['out'][0], 2)],
            ['দিন শেষে আছে', round($d['rows']->sum('close'), 2)],
            ['বিক্রি', round($t['sales'][0], 2), $t['sales'][1]],
            ['নতুন বাকি', round($t['due'][0], 2), $t['due'][1]],
            [],
            ['কোথায় কত টাকা', 'শুরুতে', 'ঢুকলো', 'বের হলো', 'দিন শেষে'],
            ...$d['rows']->map(fn ($r) => [$r['name'], $r['open'], round($r['in'], 2), round($r['out'], 2), $r['close']])->all(),
        ];
        foreach (['in' => 'টাকা আসলো', 'out' => 'টাকা গেলো'] as $k => $title) {
            array_push($lines, [], [$title, 'বিবরণ', 'ভাউচার', 'কোথায়', 'টাকা']);
            foreach ($d['moves'][$k] as $m) {
                $lines[] = [$m['name'], $m['detail'], $m['ref'], $m['account'], $m['amount']];
            }
        }

        return response()->streamDownload(function () use ($lines) {
            $out = fopen('php://output', 'w');
            fwrite($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            foreach ($lines as $l) {
                $this->putRow($out, $l);
            }
            fclose($out);
        }, 'daily-statement-' . $d['date']->toDateString() . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function archive(ReportArchive $archive)
    {
        AccountsAccess::authorize('reports');
        abort_unless(Storage::disk('local')->exists($archive->path), 404);

        return response(Storage::disk('local')->get($archive->path))->header('Content-Type', 'text/html; charset=UTF-8');
    }

    public function closing(DayClosing $closing)
    {
        AccountsAccess::authorize('reports');
        abort_unless($closing->pdf_path && Storage::disk('local')->exists($closing->pdf_path), 404);

        return response(Storage::disk('local')->get($closing->pdf_path))->header('Content-Type', 'text/html; charset=UTF-8');
    }
}
