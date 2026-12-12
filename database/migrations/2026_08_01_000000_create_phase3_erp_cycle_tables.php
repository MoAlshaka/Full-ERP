<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Sales Orders (O2C: Quotation -> Sales Order -> Delivery Note -> Sales Invoice)
        Schema::create('sales_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->string('order_no');
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('quotation_id')->nullable()->constrained('quotations')->nullOnDelete();
            $table->foreignId('delegate_id')->nullable()->constrained('delegates')->nullOnDelete();
            $table->date('date');
            $table->date('expected_delivery_date')->nullable();
            $table->enum('status', ['draft', 'confirmed', 'partial_delivered', 'delivered', 'invoiced', 'cancelled'])->default('draft');
            $table->decimal('subtotal', 15, 3)->default(0);
            $table->decimal('discount_amount', 15, 3)->default(0);
            $table->decimal('tax_amount', 15, 3)->default(0);
            $table->decimal('total_amount', 15, 3)->default(0);
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'order_no']);
        });

        Schema::create('sales_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_order_id')->constrained('sales_orders')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->decimal('quantity', 15, 3);
            $table->decimal('delivered_quantity', 15, 3)->default(0);
            $table->decimal('unit_price', 15, 3);
            $table->decimal('subtotal', 15, 3);
            $table->timestamps();
        });

        // 2. Delivery Notes (Goods Issue separating physical dispatch from billing)
        Schema::create('delivery_notes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->string('delivery_no');
            $table->foreignId('sales_order_id')->nullable()->constrained('sales_orders')->nullOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->date('date');
            $table->enum('status', ['draft', 'dispatched', 'cancelled'])->default('draft');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'delivery_no']);
        });

        Schema::create('delivery_note_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_note_id')->constrained('delivery_notes')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->decimal('quantity', 15, 3);
            $table->timestamps();
        });

        // 3. Goods Receipt Notes (P2P: PO -> GRN -> 3-Way Match -> Purchase Invoice)
        Schema::create('goods_receipt_notes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->string('grn_no');
            $table->foreignId('purchase_order_id')->nullable()->constrained('purchase_orders')->nullOnDelete();
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->date('date');
            $table->enum('status', ['draft', 'received', 'invoiced', 'cancelled'])->default('draft');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'grn_no']);
        });

        Schema::create('goods_receipt_note_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goods_receipt_note_id')->constrained('goods_receipt_notes')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->decimal('ordered_quantity', 15, 3)->default(0);
            $table->decimal('received_quantity', 15, 3);
            $table->decimal('unit_cost', 15, 3)->default(0);
            $table->timestamps();
        });

        // 4. Cross-document cycle links
        if (!Schema::hasColumn('quotations', 'deal_id')) {
            Schema::table('quotations', function (Blueprint $table) {
                $table->foreignId('deal_id')->nullable()->after('customer_id')->constrained('deals')->nullOnDelete();
            });
        }

        if (!Schema::hasColumn('sales_invoices', 'sales_order_id')) {
            Schema::table('sales_invoices', function (Blueprint $table) {
                $table->foreignId('sales_order_id')->nullable()->after('quotation_id')->constrained('sales_orders')->nullOnDelete();
            });
        }

        if (!Schema::hasColumn('purchase_invoices', 'purchase_order_id')) {
            Schema::table('purchase_invoices', function (Blueprint $table) {
                $table->foreignId('purchase_order_id')->nullable()->after('warehouse_id')->constrained('purchase_orders')->nullOnDelete();
                $table->foreignId('goods_receipt_note_id')->nullable()->after('purchase_order_id')->constrained('goods_receipt_notes')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('purchase_invoices', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_invoices', 'goods_receipt_note_id')) {
                $table->dropConstrainedForeignId('goods_receipt_note_id');
            }
            if (Schema::hasColumn('purchase_invoices', 'purchase_order_id')) {
                $table->dropConstrainedForeignId('purchase_order_id');
            }
        });

        Schema::table('sales_invoices', function (Blueprint $table) {
            if (Schema::hasColumn('sales_invoices', 'sales_order_id')) {
                $table->dropConstrainedForeignId('sales_order_id');
            }
        });

        Schema::table('quotations', function (Blueprint $table) {
            if (Schema::hasColumn('quotations', 'deal_id')) {
                $table->dropConstrainedForeignId('deal_id');
            }
        });

        Schema::dropIfExists('goods_receipt_note_items');
        Schema::dropIfExists('goods_receipt_notes');
        Schema::dropIfExists('delivery_note_items');
        Schema::dropIfExists('delivery_notes');
        Schema::dropIfExists('sales_order_items');
        Schema::dropIfExists('sales_orders');
    }
};
