<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Courier;
use Illuminate\Database\Seeder;

/**
 * Seeds the system chart of accounts from docs/ecomX-accounts-cases.md
 * (Part 2). These rows are is_system=true — non-deletable, and their
 * code/type/normal_balance shouldn't be edited from the UI. Users add their
 * own cash/bank accounts, expense categories, and fixed-asset categories as
 * non-system children under the matching parent below.
 *
 * Only the everyday heads: loan, VAT, fixed asset, payroll … heads are made on
 * first use, see App\Services\Profiles\LedgerAccounts::ON_DEMAND.
 */
class AccountSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            // Assets
            ['code' => '1010', 'name' => 'Cash',                       'type' => 'asset',     'subtype' => 'cash'],
            ['code' => '1020', 'name' => 'Bank',                       'type' => 'asset',     'subtype' => 'bank'],
            ['code' => '1030', 'name' => 'Mobile Banking',             'type' => 'asset',     'subtype' => 'mobile_banking'],
            ['code' => '1045', 'name' => 'Courier Cash',                'type' => 'asset',     'subtype' => 'courier', 'is_control_account' => true],
            ['code' => '1100', 'name' => 'Accounts Receivable',        'type' => 'asset',     'subtype' => 'receivable', 'is_control_account' => true],
            ['code' => '1200', 'name' => 'Inventory',                  'type' => 'asset',     'subtype' => null],

            // Liabilities
            ['code' => '2100', 'name' => 'Accounts Payable',            'type' => 'liability', 'subtype' => 'payable', 'is_control_account' => true],

            // Equity
            ['code' => '3000', 'name' => 'Owner Capital',               'type' => 'equity',    'subtype' => null],
            ['code' => '3100', 'name' => 'Owner Drawings',              'type' => 'equity',    'subtype' => 'contra_equity', 'normal_balance' => 'debit'],

            // Income
            ['code' => '4000', 'name' => 'Sales',                       'type' => 'income',    'subtype' => null],
            ['code' => '4050', 'name' => 'Shipping Income',             'type' => 'income',    'subtype' => null],
            ['code' => '4100', 'name' => 'Other Income',                'type' => 'income',    'subtype' => null],
            ['code' => '4900', 'name' => 'Sales Return',                'type' => 'income',    'subtype' => 'contra_income', 'normal_balance' => 'debit'],
            ['code' => '4910', 'name' => 'Sales Discount',              'type' => 'income',    'subtype' => 'contra_income', 'normal_balance' => 'debit'],

            // Expenses
            ['code' => '5000', 'name' => 'Cost of Goods Sold',           'type' => 'expense',   'subtype' => 'cogs'],
            ['code' => '5100', 'name' => 'Expenses',                     'type' => 'expense',   'subtype' => null],
            ['code' => '5300', 'name' => 'Transfer / Bank Charge',       'type' => 'expense',   'subtype' => 'fee'],
        ];

        $expenseSubCategories = [
            ['code' => '5110', 'name' => 'Advertising',       'parent_code' => '5100'],
            ['code' => '5120', 'name' => 'Courier Expense',   'parent_code' => '5100'],
            ['code' => '5130', 'name' => 'Salary',             'parent_code' => '5100'],
            ['code' => '5140', 'name' => 'Rent',               'parent_code' => '5100'],
            ['code' => '5150', 'name' => 'Packaging',          'parent_code' => '5100'],
            ['code' => '5170', 'name' => 'Utilities',          'parent_code' => '5100'],
            ['code' => '5190', 'name' => 'Miscellaneous Expense', 'parent_code' => '5100'],
        ];

        $codeToId = [];

        foreach ($accounts as $account) {
            $normalBalance = $account['normal_balance']
                ?? \App\Enums\Accounts\AccountType::from($account['type'])->defaultNormalBalance()->value;

            $model = Account::updateOrCreate(
                ['code' => $account['code']],
                [
                    'name'               => $account['name'],
                    'type'               => $account['type'],
                    'subtype'            => $account['subtype'] ?? null,
                    'normal_balance'     => $normalBalance,
                    'is_control_account' => $account['is_control_account'] ?? false,
                    'is_system'          => true,
                    'is_active'          => true,
                    'currency_id'        => $account['currency_id'] ?? null,
                ]
            );

            $codeToId[$account['code']] = $model->id;
        }

        foreach ($expenseSubCategories as $sub) {
            Account::updateOrCreate(
                ['code' => $sub['code']],
                [
                    'name'           => $sub['name'],
                    'type'           => 'expense',
                    'subtype'        => null,
                    'normal_balance' => 'debit',
                    'parent_id'      => $codeToId[$sub['parent_code']],
                    'is_system'      => false,
                    'is_active'      => true,
                ]
            );
        }

        $this->seedCourierCashAccounts($codeToId['1045']);
    }

    /**
     * One "Courier Cash" sub-account per courier (1046, 1047, ...) — tracks
     * COD money that courier is physically holding after collecting it on
     * delivery but before remitting it to a real bank account, separately
     * per courier so their balances (and later settlement via
     * PostCodSettlement) don't get mixed together under one shared bucket.
     * Runs after CourierSeeder in DatabaseSeeder, and is safe to re-run —
     * a courier added later just gets its account created on the next seed.
     */
    protected function seedCourierCashAccounts(int $courierCashParentId): void
    {
        $nextCode = 1046;

        foreach (Courier::orderBy('sort_order')->get() as $courier) {
            $account = Account::firstOrNew(['courier_id' => $courier->id]);

            if ($account->exists) {
                continue;
            }

            while (Account::where('code', (string) $nextCode)->exists()) {
                $nextCode++;
            }

            $account->fill([
                'code'           => (string) $nextCode,
                'name'           => $courier->name,
                'type'           => 'asset',
                'subtype'        => 'courier',
                'normal_balance' => 'debit',
                'parent_id'      => $courierCashParentId,
                'courier_id'     => $courier->id,
                'is_system'      => true,
                'is_active'      => true,
            ])->save();

            $nextCode++;
        }
    }
}
