<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "Miscellaneous Expense" as an expense category (under Expenses, 5100).
 * Fresh installs get it from AccountSeeder.
 */
return new class extends Migration
{
    public const NAME = 'Miscellaneous Expense';

    public function up(): void
    {
        $parentId = DB::table('accounts')->where('code', '5100')->value('id');
        if (! $parentId || DB::table('accounts')->where('parent_id', $parentId)->where('name', self::NAME)->whereNull('deleted_at')->exists()) {
            return;
        }

        // 5190 unless a category added by hand already has it.
        $code = 5190;
        while (DB::table('accounts')->where('code', (string) $code)->exists()) {
            $code++;
        }

        DB::table('accounts')->insert([
            'code' => (string) $code, 'name' => self::NAME, 'type' => 'expense', 'normal_balance' => 'debit', 'parent_id' => $parentId,
            'is_system' => false, 'is_active' => true, 'opening_balance' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('accounts')->where('name', self::NAME)->where('type', 'expense')->where('is_system', false)
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('journal_entry_lines')->whereColumn('journal_entry_lines.account_id', 'accounts.id'))
            ->delete();
    }
};
