<?php

namespace Tests\Feature\Accounts;

use App\Models\User;
use Database\Seeders\AccountSeeder;
use Database\Seeders\AssignPermissionSeeder;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountsAdminUiSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->seed(AssignPermissionSeeder::class);
        $this->seed(CurrencySeeder::class);
        $this->seed(AccountSeeder::class);
    }

    protected function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('superadmin');

        return $user;
    }

    public function test_fee_report_renders(): void
    {
        $this->actingAs($this->admin())->get(route('admin.accounts.reports.fees'))->assertOk();
    }

    public function test_opening_balance_settings_page_renders(): void
    {
        $this->actingAs($this->admin())->get(route('admin.accounts.settings.opening-balance'))->assertOk();
    }

    public function test_chart_of_accounts_settings_page_renders(): void
    {
        $this->actingAs($this->admin())->get(route('admin.accounts.settings.chart-of-accounts'))->assertOk();
    }

    public function test_fiscal_periods_settings_page_renders(): void
    {
        $this->actingAs($this->admin())->get(route('admin.accounts.settings.fiscal-periods'))->assertOk();
    }
}
