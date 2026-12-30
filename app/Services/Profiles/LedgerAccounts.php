<?php

namespace App\Services\Profiles;

use App\Models\Account;
use RuntimeException;

/**
 * The chart-of-accounts rows the Master Profiles pages post to and read
 * from, looked up by their system code once per request.
 */
class LedgerAccounts
{
    public const RECEIVABLE       = '1100';
    public const SUPPLIER_ADVANCE = '1150';
    public const SALARY_ADVANCE   = '1160';
    public const PAYABLE          = '2100';
    public const SALARY_PAYABLE   = '2400';
    public const LOAN_PAYABLE     = '2200';
    public const CAPITAL          = '3000';
    public const DRAWINGS         = '3100';
    public const OPENING_EQUITY   = '3950';
    public const INTEREST_EXPENSE = '5400';
    public const SALARY_EXPENSE   = '5130';
    public const MISC_EXPENSE     = '5190';

    /**
     * Heads that aren't in the default chart: made the first time something is
     * posted to them. code => [name, type, subtype, normal balance, parent code]
     */
    public const ON_DEMAND = [
        '1050' => ['Courier COD Receivable', 'asset', 'receivable', 'debit', null],
        '1060' => ['Gateway Receivable', 'asset', 'receivable', 'debit', null],
        '1150' => ['Supplier Advance', 'asset', 'receivable', 'debit', null],
        '1160' => ['Salary Advance', 'asset', 'receivable', 'debit', null],
        '1500' => ['Fixed Assets', 'asset', 'fixed_asset', 'debit', null],
        '1510' => ['Accumulated Depreciation', 'asset', 'contra_asset', 'credit', null],
        '2200' => ['Loan Payable', 'liability', 'payable', 'credit', null],
        '2300' => ['VAT Payable', 'liability', 'tax', 'credit', null],
        '2400' => ['Salary Payable', 'liability', 'payable', 'credit', null],
        '2410' => ['Tax Deducted (TDS) Payable', 'liability', 'tax', 'credit', null],
        '2450' => ['Rebate Payable', 'liability', 'payable', 'credit', null],
        '3950' => ['Opening Balance Equity', 'equity', null, 'credit', null],
        '4950' => ['Sales Rebate', 'income', 'contra_income', 'debit', null],
        '5160' => ['Repairs & maintenance', 'expense', null, 'debit', '5100'],
        '5190' => ['Miscellaneous Expense', 'expense', null, 'debit', '5100'],
        '5400' => ['Interest Expense', 'expense', null, 'debit', null],
        '5500' => ['Depreciation Expense', 'expense', null, 'debit', null],
        '5810' => ['Commission Expense', 'expense', null, 'debit', null],
        '5910' => ['Stock Loss', 'expense', null, 'debit', null],
    ];

    public const CASH_SUBTYPES = ['cash', 'bank', 'mobile_banking'];

    /** @var array<string, int>|null */
    protected ?array $ids = null;

    /** Account id by code, 0 when the chart hasn't been seeded with it. */
    public function id(string $code): int
    {
        $this->ids ??= Account::query()->whereNotNull('code')->pluck('id', 'code')->map(fn ($id) => (int) $id)->all();

        return $this->ids[$code] ?? 0;
    }

    public function require(string $code): int
    {
        return $this->id($code) ?: $this->create($code);
    }

    /**
     * The id isn't kept in $ids: when the surrounding transaction rolls back,
     * the next lookup must not find an account that no longer exists.
     */
    protected function create(string $code): int
    {
        [$name, $type, $subtype, $normal, $parent] = self::ON_DEMAND[$code]
            ?? throw new RuntimeException("Ledger account {$code} is missing — run the AccountSeeder.");

        $account = Account::withTrashed()->firstOrCreate(['code' => $code], [
            'name' => $name, 'type' => $type, 'subtype' => $subtype, 'normal_balance' => $normal, 'parent_id' => $parent ? ($this->id($parent) ?: null) : null,
            'is_control_account' => in_array($subtype, ['receivable', 'payable'], true), 'is_system' => $parent === null, 'is_active' => true,
        ]);
        if ($account->trashed()) {
            $account->restore();
        }

        return (int) $account->id;
    }

    /** Cash, bank and mobile-banking accounts money can move through, for the voucher modals. */
    public function cashAccounts(): array
    {
        // A parent that only groups child accounts (e.g. "Bank" over City Bank /
        // DBBL) is left out unless something was posted to it directly.
        return Account::query()
            ->where('is_active', true)
            ->whereIn('subtype', self::CASH_SUBTYPES)
            ->where(fn ($q) => $q->whereDoesntHave('children', fn ($c) => $c->where('is_active', true))->orWhereHas('lines'))
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'subtype', 'account_number', 'description', 'opening_balance', 'normal_balance', 'last_reconciled_at', 'last_reconciled_balance', 'parent_id'])
            ->map(fn (Account $a) => [
                'id' => $a->id, 'name' => $a->name, 'subtype' => $a->subtype, 'number' => $a->account_number ?: $a->description,
                'last_reconciled_at' => $a->last_reconciled_at,
            ])
            ->all();
    }
}
