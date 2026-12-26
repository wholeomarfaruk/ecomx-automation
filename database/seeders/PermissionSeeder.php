<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            'superadmin',
            'admin',
            'user',
        ];
        foreach ($roles as $role) {
            // Role::create(['name' => $role]);
            Role::updateOrCreate(['name' => $role]);
        }

        //permissions
        $permissions = [
            //user
            'user.show',
            'user.view',
            'user.create',
            'user.edit',
            'user.delete',
            'user.role_assign',
            'user.role_remove',

            //permissions
            'permission.show',
            'permission.view',
            'permission.create',
            'permission.edit',
            'permission.delete',

            //roles
            'role.view',
            'role.create',
            'role.edit',
            'role.delete',

            //panel
            'panel.show',
            'panel.view',
            'panel.create',
            'panel.edit',
            'panel.delete',

            //dashboard
            'dashboard.readonly',
            'dashboard.view',

            //UI components
            'ui.show',
            'ui_components.view',

            //advance
            'developer_tools.view',
            'system_health.view',
            'license_configuration.view',
            'license_configuration.manage',
            'sms_configuration.view',
            'sms_configuration.manage',
            'email_configuration.view',
            'email_configuration.manage',
            'notification_configuration.view',
            'notification_configuration.manage',

            //catalog - categories
            'category.view',
            'category.create',
            'category.edit',
            'category.delete',

            //catalog - brands
            'brand.view',
            'brand.create',
            'brand.edit',
            'brand.delete',

            //catalog - products
            'product.view',
            'product.create',
            'product.edit',
            'product.delete',

            //catalog - attributes
            'attribute.view',
            'attribute.create',
            'attribute.edit',
            'attribute.delete',

            //purchase - suppliers
            'supplier.view',
            'supplier.create',
            'supplier.edit',
            'supplier.delete',

            //purchase - orders
            'purchase_order.view',
            'purchase_order.create',
            'purchase_order.edit',
            'purchase_order.delete',

            //courier configuration
            'courier_configuration.view',
            'courier_configuration.manage',

            //accounts - dashboard & transactions
            'accounts_dashboard.view',
            'accounts_transaction.view',
            'accounts_transaction.create',
            'accounts_transaction.edit',
            'accounts_transaction.void',

            //accounts - cash & bank
            'accounts_cash_account.view',
            'accounts_cash_account.manage',

            //accounts - receivables
            'accounts_receivable.view',
            'accounts_receivable.manage',

            //accounts - payables
            'accounts_payable.view',
            'accounts_payable.manage',

            //accounts - loans
            'accounts_loan.view',
            'accounts_loan.manage',

            //accounts - expenses
            'accounts_expense.view',
            'accounts_expense.manage',

            //accounts - fixed assets
            'accounts_fixed_asset.view',
            'accounts_fixed_asset.manage',

            //accounts - owner equity
            'accounts_owner_equity.manage',

            //accounts - reports
            'accounts_report.view',

            //accounts - journal entries / settings (advanced)
            'journal_entry.view',
            'journal_entry.create',
            'journal_entry.void',
            'accounts_settings.manage',
            'fiscal_period.manage',

            //users - master profile
            'master_profile.view',
            'master_profile.create',
            'master_profile.edit',
            'master_profile.delete',

            //users - devices, blocks, active
            'user_device.view',
            'user_block.view',
            'user_block.manage',
            'active_user.view',

            //sales - orders
            'order.view',
            'order.create',
            'order.edit',
            'order.delete',
            'order.status_change',
            'order.print',

            //sales - coupons
            'coupon.view',
            'coupon.create',
            'coupon.edit',
            'coupon.delete',
            'coupon_usage.view',

            //sales - offers
            'offer.view',
            'offer.create',
            'offer.edit',
            'offer.delete',

            //sales - pos
            'pos.access',
            'pos_register.view',
            'pos_register.manage',
            'pos_session.view',
            'pos_session.open',
            'pos_session.close',

            //customers
            'customer.view',
            'customer.create',
            'customer.edit',
            'customer.delete',
            'customer_group.view',
            'customer_group.create',
            'customer_group.edit',
            'customer_group.delete',
            'cart.view',
            'combo.view',
            'loved_product.view',

            //customers - reviews
            'review.view',
            'review.create',
            'review.edit',
            'review.delete',
            'review.approve',
            'review_settings.manage',

            //purchase - supplier invoices & ledger
            'supplier_invoice.view',
            'supplier_invoice.create',
            'supplier_invoice.edit',
            'supplier_invoice.delete',
            'supplier_ledger.view',

            //inventory
            'stock.view',
            'stock.adjust',
            'stock_in.create',
            'batch.view',
            'stock_movement.view',
            'warehouse.view',
            'warehouse.create',
            'warehouse.edit',
            'warehouse.delete',
            'inventory_settings.manage',

            //accounts - chart of accounts & opening balance
            'chart_of_account.view',
            'chart_of_account.manage',
            'opening_balance.manage',

            //marketing
            'marketing_dashboard.view',
            'marketing_journey.view',
            'marketing_campaign.view',
            'marketing_campaign.manage',
            'marketing_analytics.view',
            'marketing_report.view',
            'marketing_settings.manage',

            //frontend / storefront
            'frontend.view',
            'frontend.manage',
            'appearance.manage',
            'theme.manage',
            'menu.manage',

            //landing pages
            'landing_page.view',
            'landing_page.create',
            'landing_page.edit',
            'landing_page.delete',
            'landing_page_settings.manage',

            //settings
            'settings.view',
            'settings.manage',
            'shipping.view',
            'shipping.manage',
            'site_settings.view',
            'site_settings.manage',
            'location.view',
            'location.manage',
            'gender.manage',
            'currency.view',
            'currency.manage',
            'branch.view',
            'branch.create',
            'branch.edit',
            'branch.delete',
            'language.view',
            'language.create',
            'language.edit',
            'language.delete',

            //logs & media
            'activity_log.view',
            'visit.view',
            'media.view',
            'media.upload',
            'media.delete',

            //sidebar menus not covered above
            'frontend_component.manage',
            'landing_page_template.view',
            'icon.view',
            'marketing_source.view',
            'marketing_product.view',
            'marketing_customer.view',
            'marketing_audience.view',
            'marketing_event.view',
            'marketing_attribution.view',
            'marketing_integration.manage',

            //fraud checker
            'fraud_checker.manage',

            //issues
            'issue.view',
            'issue.manage',

        ];
        // Matched by name, never by id: migrations add permissions too
        // (accounts.*, issue.*), so the ids differ from site to site.
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }
    }
}
