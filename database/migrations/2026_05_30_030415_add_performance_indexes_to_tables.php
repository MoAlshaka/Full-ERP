<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Products table indexes
        Schema::table('products', function (Blueprint $table) {
            $table->index('category_id');
            $table->index('brand_id');
            $table->index('status');
            $table->index(['tenant_id', 'status']);
        });

        // Categories table indexes
        Schema::table('categories', function (Blueprint $table) {
            $table->index('parent_id');
            $table->index('status');
        });

        // Brands table indexes
        Schema::table('brands', function (Blueprint $table) {
            $table->index('status');
        });

        // Warehouses table indexes
        Schema::table('warehouses', function (Blueprint $table) {
            $table->index('status');
        });

        // Customers table indexes
        Schema::table('customers', function (Blueprint $table) {
            $table->index('status');
            $table->index(['tenant_id', 'status']);
        });

        // Suppliers table indexes
        Schema::table('suppliers', function (Blueprint $table) {
            $table->index('status');
            $table->index(['tenant_id', 'status']);
        });

        // Purchase invoices table indexes
        Schema::table('purchase_invoices', function (Blueprint $table) {
            $table->index('supplier_id');
            $table->index('warehouse_id');
            $table->index('date');
            $table->index('status');
            $table->index('payment_status');
            $table->index(['tenant_id', 'supplier_id']);
            $table->index(['tenant_id', 'warehouse_id']);
            $table->index(['tenant_id', 'date']);
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'payment_status']);
        });

        // Purchase invoice items table indexes
        Schema::table('purchase_invoice_items', function (Blueprint $table) {
            $table->index('purchase_invoice_id');
            $table->index('product_id');
        });

        // Sales invoices table indexes
        Schema::table('sales_invoices', function (Blueprint $table) {
            $table->index('customer_id');
            $table->index('warehouse_id');
            $table->index('date');
            $table->index('status');
            $table->index('payment_status');
            $table->index(['tenant_id', 'customer_id']);
            $table->index(['tenant_id', 'warehouse_id']);
            $table->index(['tenant_id', 'date']);
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'payment_status']);
        });

        // Sales invoice items table indexes
        Schema::table('sales_invoice_items', function (Blueprint $table) {
            $table->index('sales_invoice_id');
            $table->index('product_id');
        });

        // Inventory movements table indexes
        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->index('type');
            $table->index('reference_id');
            $table->index('user_id');
            $table->index(['tenant_id', 'type']);
            $table->index(['tenant_id', 'reference_id']);
        });

        // Journal entries table indexes
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->index('date');
            $table->index('type');
            $table->index('user_id');
            $table->index(['tenant_id', 'date']);
            $table->index(['tenant_id', 'type']);
        });

        // Journal items table indexes
        Schema::table('journal_items', function (Blueprint $table) {
            $table->index('journal_entry_id');
            $table->index('account_id');
        });

        // Sales returns table indexes
        Schema::table('sales_returns', function (Blueprint $table) {
            $table->index('customer_id');
            $table->index('warehouse_id');
            $table->index('date');
            $table->index('status');
            $table->index(['tenant_id', 'customer_id']);
            $table->index(['tenant_id', 'warehouse_id']);
            $table->index(['tenant_id', 'date']);
            $table->index(['tenant_id', 'status']);
        });

        // Sales return items table indexes
        Schema::table('sales_return_items', function (Blueprint $table) {
            $table->index('sales_return_id');
            $table->index('product_id');
        });

        // Purchase returns table indexes
        Schema::table('purchase_returns', function (Blueprint $table) {
            $table->index('supplier_id');
            $table->index('warehouse_id');
            $table->index('date');
            $table->index('status');
            $table->index(['tenant_id', 'supplier_id']);
            $table->index(['tenant_id', 'warehouse_id']);
            $table->index(['tenant_id', 'date']);
            $table->index(['tenant_id', 'status']);
        });

        // Purchase return items table indexes
        Schema::table('purchase_return_items', function (Blueprint $table) {
            $table->index('purchase_return_id');
            $table->index('product_id');
        });

        // Stock transfers table indexes
        Schema::table('stock_transfers', function (Blueprint $table) {
            $table->index('from_warehouse_id');
            $table->index('to_warehouse_id');
            $table->index('date');
            $table->index('status');
            $table->index(['tenant_id', 'from_warehouse_id']);
            $table->index(['tenant_id', 'to_warehouse_id']);
            $table->index(['tenant_id', 'date']);
            $table->index(['tenant_id', 'status']);
        });

        // Stock transfer items table indexes
        Schema::table('stock_transfer_items', function (Blueprint $table) {
            $table->index('stock_transfer_id');
            $table->index('product_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Products table
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['category_id']);
            $table->dropIndex(['brand_id']);
            $table->dropIndex(['status']);
            $table->dropIndex(['tenant_id', 'status']);
        });

        // Categories table
        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex(['parent_id']);
            $table->dropIndex(['status']);
        });

        // Brands table
        Schema::table('brands', function (Blueprint $table) {
            $table->dropIndex(['status']);
        });

        // Warehouses table
        Schema::table('warehouses', function (Blueprint $table) {
            $table->dropIndex(['status']);
        });

        // Customers table
        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['tenant_id', 'status']);
        });

        // Suppliers table
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['tenant_id', 'status']);
        });

        // Purchase invoices table
        Schema::table('purchase_invoices', function (Blueprint $table) {
            $table->dropIndex(['supplier_id']);
            $table->dropIndex(['warehouse_id']);
            $table->dropIndex(['date']);
            $table->dropIndex(['status']);
            $table->dropIndex(['payment_status']);
            $table->dropIndex(['tenant_id', 'supplier_id']);
            $table->dropIndex(['tenant_id', 'warehouse_id']);
            $table->dropIndex(['tenant_id', 'date']);
            $table->dropIndex(['tenant_id', 'status']);
            $table->dropIndex(['tenant_id', 'payment_status']);
        });

        // Purchase invoice items table
        Schema::table('purchase_invoice_items', function (Blueprint $table) {
            $table->dropIndex(['purchase_invoice_id']);
            $table->dropIndex(['product_id']);
        });

        // Sales invoices table
        Schema::table('sales_invoices', function (Blueprint $table) {
            $table->dropIndex(['customer_id']);
            $table->dropIndex(['warehouse_id']);
            $table->dropIndex(['date']);
            $table->dropIndex(['status']);
            $table->dropIndex(['payment_status']);
            $table->dropIndex(['tenant_id', 'customer_id']);
            $table->dropIndex(['tenant_id', 'warehouse_id']);
            $table->dropIndex(['tenant_id', 'date']);
            $table->dropIndex(['tenant_id', 'status']);
            $table->dropIndex(['tenant_id', 'payment_status']);
        });

        // Sales invoice items table
        Schema::table('sales_invoice_items', function (Blueprint $table) {
            $table->dropIndex(['sales_invoice_id']);
            $table->dropIndex(['product_id']);
        });

        // Inventory movements table
        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->dropIndex(['reference_id']);
            $table->dropIndex(['user_id']);
            $table->dropIndex(['tenant_id', 'type']);
            $table->dropIndex(['tenant_id', 'reference_id']);
        });

        // Journal entries table
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->dropIndex(['date']);
            $table->dropIndex(['type']);
            $table->dropIndex(['user_id']);
            $table->dropIndex(['tenant_id', 'date']);
            $table->dropIndex(['tenant_id', 'type']);
        });

        // Journal items table
        Schema::table('journal_items', function (Blueprint $table) {
            $table->dropIndex(['journal_entry_id']);
            $table->dropIndex(['account_id']);
        });

        // Sales returns table
        Schema::table('sales_returns', function (Blueprint $table) {
            $table->dropIndex(['customer_id']);
            $table->dropIndex(['warehouse_id']);
            $table->dropIndex(['date']);
            $table->dropIndex(['status']);
            $table->dropIndex(['tenant_id', 'customer_id']);
            $table->dropIndex(['tenant_id', 'warehouse_id']);
            $table->dropIndex(['tenant_id', 'date']);
            $table->dropIndex(['tenant_id', 'status']);
        });

        // Sales return items table
        Schema::table('sales_return_items', function (Blueprint $table) {
            $table->dropIndex(['sales_return_id']);
            $table->dropIndex(['product_id']);
        });

        // Purchase returns table
        Schema::table('purchase_returns', function (Blueprint $table) {
            $table->dropIndex(['supplier_id']);
            $table->dropIndex(['warehouse_id']);
            $table->dropIndex(['date']);
            $table->dropIndex(['status']);
            $table->dropIndex(['tenant_id', 'supplier_id']);
            $table->dropIndex(['tenant_id', 'warehouse_id']);
            $table->dropIndex(['tenant_id', 'date']);
            $table->dropIndex(['tenant_id', 'status']);
        });

        // Purchase return items table
        Schema::table('purchase_return_items', function (Blueprint $table) {
            $table->dropIndex(['purchase_return_id']);
            $table->dropIndex(['product_id']);
        });

        // Stock transfers table
        Schema::table('stock_transfers', function (Blueprint $table) {
            $table->dropIndex(['from_warehouse_id']);
            $table->dropIndex(['to_warehouse_id']);
            $table->dropIndex(['date']);
            $table->dropIndex(['status']);
            $table->dropIndex(['tenant_id', 'from_warehouse_id']);
            $table->dropIndex(['tenant_id', 'to_warehouse_id']);
            $table->dropIndex(['tenant_id', 'date']);
            $table->dropIndex(['tenant_id', 'status']);
        });

        // Stock transfer items table
        Schema::table('stock_transfer_items', function (Blueprint $table) {
            $table->dropIndex(['stock_transfer_id']);
            $table->dropIndex(['product_id']);
        });
    }
};
