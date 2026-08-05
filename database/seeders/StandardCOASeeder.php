<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Account;
use Illuminate\Support\Facades\Auth;

class StandardCOASeeder extends Seeder
{
    public function run(): void
    {
        // This seeder can be run for a specific tenant manually if needed
        // For development, we'll assume there's a tenant or we'll just define the logic
    }

    public static function seedForTenant($tenantId)
    {
        $coa = [
            // Assets
            ['code' => '1000', 'name' => ['ar' => 'الأصول', 'en' => 'Assets'], 'type' => 'asset', 'is_group' => true, 'parent_id' => null, 'children' => [
                ['code' => '1100', 'name' => ['ar' => 'الأصول المتداولة', 'en' => 'Current Assets'], 'type' => 'asset', 'is_group' => true, 'children' => [
                    ['code' => '1101', 'name' => ['ar' => 'الصندوق (الخزينة)', 'en' => 'Main Cash'], 'type' => 'asset', 'is_group' => false],
                    ['code' => '1102', 'name' => ['ar' => 'البنك', 'en' => 'Bank'], 'type' => 'asset', 'is_group' => false],
                    ['code' => '1103', 'name' => ['ar' => 'حسابات العملاء', 'en' => 'Accounts Receivable'], 'type' => 'asset', 'is_group' => false],
                    ['code' => '1104', 'name' => ['ar' => 'مخزون البضاعة', 'en' => 'Inventory'], 'type' => 'asset', 'is_group' => false],
                    ['code' => '1105', 'name' => ['ar' => 'ضريبة القيمة المضافة قابلة للاسترداد', 'en' => 'VAT Recoverable'], 'type' => 'asset', 'is_group' => false],
                ]],
                ['code' => '1200', 'name' => ['ar' => 'الأصول الثابتة', 'en' => 'Fixed Assets'], 'type' => 'asset', 'is_group' => true],
            ]],

            // Liabilities
            ['code' => '2000', 'name' => ['ar' => 'الخصوم (الالتزامات)', 'en' => 'Liabilities'], 'type' => 'liability', 'is_group' => true, 'parent_id' => null, 'children' => [
                ['code' => '2100', 'name' => ['ar' => 'الخصوم المتداولة', 'en' => 'Current Liabilities'], 'type' => 'liability', 'is_group' => true, 'children' => [
                    ['code' => '2101', 'name' => ['ar' => 'حسابات الموردين', 'en' => 'Accounts Payable'], 'type' => 'liability', 'is_group' => false],
                    ['code' => '2102', 'name' => ['ar' => 'ضريبة القيمة المضافة المستحقة', 'en' => 'VAT Payable'], 'type' => 'liability', 'is_group' => false],
                ]],
            ]],

            // Equity
            ['code' => '3000', 'name' => ['ar' => 'حقوق الملكية', 'en' => 'Equity'], 'type' => 'equity', 'is_group' => true, 'parent_id' => null, 'children' => [
                ['code' => '3100', 'name' => ['ar' => 'رأس المال', 'en' => 'Capital'], 'type' => 'equity', 'is_group' => false],
            ]],

            // Revenue
            ['code' => '4000', 'name' => ['ar' => 'الإيرادات', 'en' => 'Revenue'], 'type' => 'revenue', 'is_group' => true, 'parent_id' => null, 'children' => [
                ['code' => '4100', 'name' => ['ar' => 'إيرادات المبيعات', 'en' => 'Sales Revenue'], 'type' => 'revenue', 'is_group' => false],
            ]],

            // Expenses
            ['code' => '5000', 'name' => ['ar' => 'تكلفة المبيعات', 'en' => 'Cost of Goods Sold'], 'type' => 'cogs', 'is_group' => true, 'parent_id' => null, 'children' => [
                ['code' => '5100', 'name' => ['ar' => 'تكلفة البضاعة المباعة', 'en' => 'Cost of Goods Sold'], 'type' => 'cogs', 'is_group' => false],
            ]],
            ['code' => '6000', 'name' => ['ar' => 'المصروفات العامة', 'en' => 'General Expenses'], 'type' => 'expense', 'is_group' => true, 'parent_id' => null, 'children' => [
                ['code' => '6100', 'name' => ['ar' => 'الرواتب والأجور', 'en' => 'Salaries'], 'type' => 'expense', 'is_group' => false],
                ['code' => '6200', 'name' => ['ar' => 'الإيجارات', 'en' => 'Rent'], 'type' => 'expense', 'is_group' => false],
            ]],
        ];

        self::recursiveSeed($tenantId, $coa, null);
        self::ensureVatAccountsForTenant($tenantId);
    }

    /**
     * Ensure VAT accounts exist for an existing tenant (idempotent).
     */
    public static function ensureVatAccountsForTenant($tenantId): void
    {
        $currentAssets = Account::where('tenant_id', $tenantId)->where('code', '1100')->first();
        $currentLiabilities = Account::where('tenant_id', $tenantId)->where('code', '2100')->first();

        if ($currentAssets && !Account::where('tenant_id', $tenantId)->where('code', '1105')->exists()) {
            Account::create([
                'tenant_id' => $tenantId,
                'parent_id' => $currentAssets->id,
                'code' => '1105',
                'name' => ['ar' => 'ضريبة القيمة المضافة قابلة للاسترداد', 'en' => 'VAT Recoverable'],
                'type' => 'asset',
                'is_group' => false,
                'status' => true,
            ]);
        }

        if ($currentLiabilities && !Account::where('tenant_id', $tenantId)->where('code', '2102')->exists()) {
            Account::create([
                'tenant_id' => $tenantId,
                'parent_id' => $currentLiabilities->id,
                'code' => '2102',
                'name' => ['ar' => 'ضريبة القيمة المضافة المستحقة', 'en' => 'VAT Payable'],
                'type' => 'liability',
                'is_group' => false,
                'status' => true,
            ]);
        }
    }

    private static function recursiveSeed($tenantId, $items, $parentId)
    {
        foreach ($items as $item) {
            $created = Account::create([
                'tenant_id' => $tenantId,
                'parent_id' => $parentId,
                'code' => $item['code'],
                'name' => $item['name'],
                'type' => $item['type'],
                'is_group' => $item['is_group'],
                'status' => true
            ]);

            if (isset($item['children']) && count($item['children']) > 0) {
                self::recursiveSeed($tenantId, $item['children'], $created->id);
            }
        }
    }
}
