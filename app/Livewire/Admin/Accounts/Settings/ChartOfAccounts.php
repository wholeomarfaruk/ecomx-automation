<?php

namespace App\Livewire\Admin\Accounts\Settings;

use App\Enums\Accounts\AccountType;
use App\Enums\Accounts\JournalEntryStatus;
use App\Models\Account;
use App\Services\Profiles\LedgerAccounts;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * A short chart of accounts: five groups with totals, each main account on one
 * line with its sub-accounts folded inside. Accounts nothing was posted to yet
 * are kept behind "Show unused". Loan, VAT, fixed asset … heads appear on first
 * use (LedgerAccounts::ON_DEMAND). New non-system accounts can be added. System accounts (seeded by AccountSeeder) are
 * shown but not editable/deletable from here — see Account::$fillable and
 * the is_system flag.
 */
class ChartOfAccounts extends Component
{
    public bool $createModal = false;
    public string $newName = '';
    public ?int $newParentId = null;
    public string $newDescription = '';

    /** Added on this visit: shown even though they have no entries yet. */
    #[Locked]
    public array $added = [];

    public function openCreateModal(): void
    {
        $this->reset(['newName', 'newParentId', 'newDescription']);
        $this->resetValidation();
        $this->createModal = true;
    }

    public function createAccount(): void
    {
        $this->validate([
            'newName'     => 'required|string|max:150',
            'newParentId' => 'required|exists:accounts,id',
        ]);

        $parent = Account::findOrFail($this->newParentId);

        // Next free number under the parent (1010 → 10101 …); removed heads keep their code.
        $code = (int) Account::withTrashed()->where('parent_id', $parent->id)->max('code') ?: (int) $parent->code * 10;
        do {
            $code++;
        } while (isset(LedgerAccounts::ON_DEMAND[(string) $code]) || Account::withTrashed()->where('code', (string) $code)->exists());

        $account = Account::create([
            'code'           => (string) $code,
            'name'           => $this->newName,
            'type'           => $parent->type,
            'subtype'        => $parent->subtype,
            'normal_balance' => $parent->normal_balance,
            'parent_id'      => $parent->id,
            'is_system'      => false,
            'is_active'      => true,
            'description'    => $this->newDescription ?: null,
        ]);

        $this->added[] = $account->id;
        $this->createModal = false;
        $this->dispatch('toast', ['type' => 'success', 'message' => 'Account added']);
    }

    /**
     * type → [label, total, rows]; a row is a main account with the balance of
     * everything under it. Contra accounts count as minus, so rows add up to the total.
     */
    protected function groups(Collection $accounts): array
    {
        $sums = DB::table('journal_entry_lines as l')->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->where('e.status', JournalEntryStatus::POSTED->value)
            ->groupBy('l.account_id')->selectRaw('l.account_id, SUM(l.debit) as d, SUM(l.credit) as c')
            ->get()->keyBy('account_id');

        $item = function (Account $a) use ($sums): array {
            $s = $sums[$a->id] ?? null;
            $v = $s ? round($a->normal_balance->signedDelta((float) $s->d, (float) $s->c), 2) : 0.0;

            return [
                'id' => $a->id, 'code' => $a->code, 'name' => $a->name, 'used' => ($s !== null && ($a->is_active || abs($v) >= 0.005)) || in_array($a->id, $this->added, true),
                'balance' => str_starts_with((string) $a->subtype, 'contra_') ? 0 - $v : $v,
            ];
        };

        $byParent = $accounts->groupBy(fn ($a) => $a->parent_id && $accounts->has($a->parent_id) ? $a->parent_id : 0);
        $under = function (int $id, int $depth = 0) use (&$under, $byParent, $item): array {
            $out = [];
            foreach ($depth < 10 ? $byParent->get($id, collect()) : [] as $a) {
                array_push($out, $item($a), ...$under($a->id, $depth + 1));
            }

            return $out;
        };

        $groups = [];
        foreach (AccountType::cases() as $type) {
            $rows = [];
            foreach ($byParent->get(0, collect())->where('type', $type) as $a) {
                $own = $item($a);
                $children = $under($a->id);
                $rows[] = [
                    'own' => $own['balance'], 'children' => $children,
                    'balance' => $own['balance'] + array_sum(array_column($children, 'balance')),
                    'used' => $own['used'] || in_array(true, array_column($children, 'used'), true),
                ] + $own;
            }
            $groups[$type->value] = ['label' => $type->label(), 'total' => array_sum(array_column($rows, 'balance')), 'rows' => $rows];
        }

        return $groups;
    }

    public function render(): mixed
    {
        $accounts = Account::orderBy('code')->get()->keyBy('id');
        $groups = $this->groups($accounts);

        return view('livewire.admin.accounts.settings.chart-of-accounts', [
            'groups' => $groups,
            'unused' => collect($groups)->sum(fn ($g) => collect($g['rows'])->sum(fn ($r) => $r['used'] ? collect($r['children'])->where('used', false)->count() : 1 + count($r['children']))),
        ])->layout('layouts.admin.admin');
    }
}
