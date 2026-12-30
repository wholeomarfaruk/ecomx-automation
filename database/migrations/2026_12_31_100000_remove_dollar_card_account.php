<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Cash, Bank and Mobile Banking are the only money accounts needed. The seeded
 * "Dollar Card" (1040) goes away when nothing uses it. If it has old entries it
 * must stay in the books: it is switched off when its balance is zero, and left
 * alone while it still holds money or something is waiting on it.
 */
return new class extends Migration
{
    public function up(): void
    {
        $id = DB::table('accounts')->where('code', '1040')->where('name', 'Dollar Card')->whereNull('deleted_at')->value('id');
        if (! $id) {
            return;
        }

        $waiting = DB::table('accounts')->where('parent_id', $id)->whereNull('deleted_at')->exists()
            || DB::table('recurring_expenses')->where('from_account_id', $id)->orWhere('account_id', $id)->exists()
            || DB::table('journal_entries')->whereIn('status', ['draft', 'scheduled', 'rejected'])
                ->where(fn ($q) => $q->where('money_account_id', $id)
                    ->orWhereExists(fn ($l) => $l->selectRaw('1')->from('journal_entry_lines')->whereColumn('journal_entry_lines.journal_entry_id', 'journal_entries.id')->where('journal_entry_lines.account_id', $id)))
                ->exists();
        $balance = (float) DB::table('journal_entry_lines as l')->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->where('e.status', 'posted')->where('l.account_id', $id)->sum(DB::raw('l.debit - l.credit'));
        if ($waiting || abs($balance) >= 0.005) {
            return;
        }

        $used = DB::table('journal_entry_lines')->where('account_id', $id)->exists()
            || DB::table('order_payments')->where('cash_account_id', $id)->exists();

        DB::table('accounts')->where('id', $id)->update(['is_active' => false, 'updated_at' => now()] + ($used ? [] : ['deleted_at' => now()]));
    }

    public function down(): void
    {
        DB::table('accounts')->where('code', '1040')->where('name', 'Dollar Card')
            ->update(['is_active' => true, 'deleted_at' => null, 'updated_at' => now()]);
    }
};
