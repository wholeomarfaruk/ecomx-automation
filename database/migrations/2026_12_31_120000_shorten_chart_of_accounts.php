<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fewer account heads. Heads that say the same thing are merged (their journal
 * lines move, amounts and parties untouched, so every total stays the same) and
 * heads nothing was ever posted to are removed. Loan, VAT, fixed asset … heads
 * come back by themselves on first use (LedgerAccounts::ON_DEMAND).
 *
 * What moved is noted in account_head_merges, so this can be rolled back.
 */
return new class extends Migration
{
    /** old head => head it now lives in */
    public const MERGE = [
        '2150' => '2100', '2160' => '2100',                                     // customer credit / advance → Accounts Payable
        '4150' => '4100', '4200' => '4100',                                     // late fee, gain on disposal → Other Income
        '5310' => '5300', '5320' => '5300',                                     // gateway / conversion fee → Transfer / Bank Charge
        '5180' => '5190', '5600' => '5190', '5700' => '5190', '5900' => '5190', // → Miscellaneous Expense
    ];

    public const UNUSED = [
        '1050', '1060', '1150', '1160', '1500', '1510', '2200', '2300', '2400', '2410', '2450',
        '3900', '3950', '4950', '5160', '5400', '5500', '5810', '5910',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('account_head_merges')) {
            Schema::create('account_head_merges', function (Blueprint $table) {
                $table->id();
                $table->string('source_table', 40);
                $table->unsignedBigInteger('row_id');
                $table->unsignedBigInteger('from_account_id');
                $table->index(['source_table', 'from_account_id']);
            });
        }

        DB::transaction(function () {
            $accounts = DB::table('accounts')->whereNull('deleted_at')->get()->keyBy('code');

            foreach (self::MERGE as $from => $to) {
                $a = $accounts[$from] ?? null;
                $b = $accounts[$to] ?? null;
                // A renamed "Office & misc" is the shop's own category now.
                if (! $a || ($from === '5180' && $a->name !== 'Office & misc')) {
                    continue;
                }
                // Fresh install: the seeder hasn't made the target yet, so there is nothing to move.
                if (! $b || ($to === '5190' && $b->name !== 'Miscellaneous Expense')) {
                    $this->removeIfUnused($a);

                    continue;
                }
                if (DB::table('accounts')->where('parent_id', $a->id)->whereNull('deleted_at')->exists()) {
                    continue;
                }

                foreach (['journal_entry_lines', 'recurring_expenses'] as $table) {
                    DB::table('account_head_merges')->insertUsing(['source_table', 'row_id', 'from_account_id'],
                        DB::table($table)->where('account_id', $a->id)->selectRaw("'{$table}', id, account_id"));
                    DB::table($table)->where('account_id', $a->id)->update(['account_id' => $b->id]);
                }
                if ((float) $a->monthly_budget > 0 && (float) $b->monthly_budget <= 0) {
                    DB::table('accounts')->where('id', $b->id)->update(['monthly_budget' => $a->monthly_budget]);
                }
                $this->removeIfUnused($a, false);
            }

            foreach (self::UNUSED as $code) {
                if (isset($accounts[$code])) {
                    $this->removeIfUnused($accounts[$code]);
                }
            }
        });
    }

    protected function removeIfUnused(object $a, bool $keepBudget = true): void
    {
        $refs = [
            'journal_entry_lines' => ['account_id'], 'recurring_expenses' => ['account_id', 'from_account_id'], 'loans' => ['loan_payable_account_id'],
            'fixed_assets' => ['category_account_id'], 'gateway_settlements' => ['gateway_account_id'], 'bank_reconciliations' => ['account_id'],
        ];
        foreach ($refs as $table => $columns) {
            foreach ($columns as $column) {
                if (DB::table($table)->where($column, $a->id)->exists()) {
                    return;
                }
            }
        }
        if (DB::table('accounts')->where('parent_id', $a->id)->whereNull('deleted_at')->exists()
            || abs((float) $a->opening_balance) >= 0.005 || ($keepBudget && (float) $a->monthly_budget > 0)) {
            return;
        }

        DB::table('accounts')->where('id', $a->id)->update(['deleted_at' => now()]);
        DB::table('account_head_merges')->insert(['source_table' => 'accounts', 'row_id' => $a->id, 'from_account_id' => $a->id]);
    }

    public function down(): void
    {
        DB::transaction(function () {
            $moved = fn (string $table) => DB::table('account_head_merges')->where('source_table', $table);

            DB::table('accounts')->whereIn('id', $moved('accounts')->pluck('row_id'))->update(['deleted_at' => null]);
            foreach (['journal_entry_lines', 'recurring_expenses'] as $table) {
                foreach ($moved($table)->distinct()->pluck('from_account_id') as $from) {
                    DB::table($table)->whereIn('id', $moved($table)->where('from_account_id', $from)->select('row_id'))->update(['account_id' => $from]);
                }
            }
        });

        Schema::dropIfExists('account_head_merges');
    }
};
