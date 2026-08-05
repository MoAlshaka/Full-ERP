---
description: ERP business rules — inventory, accounting, invoices, payments, and data consistency
alwaysApply: true
---

# Full-ERP — Business Rules

## Tenant Isolation Rules

1. Every tenant-owned record must have `tenant_id` matching the authenticated user
2. All FK inputs must pass `BelongsToTenant` — never reference another tenant's data
3. Services resolve tenant via `TenantContext::id()` or accept explicit `$tenantId` for seeding
4. Document numbers are unique **per tenant**, not globally
5. `TenantSetting::set()` uses authenticated user's `tenant_id`

## Inventory Rules

### Stock Updates

All quantity changes go through **`InventoryService::adjustStock()`** or **`transferStock()`**.

| Type | Direction | Triggered By |
|------|-----------|--------------|
| `opening` | + | Opening balance / demo seed |
| `purchase` | + | Purchase invoice complete |
| `sales` | − | Sales invoice complete |
| `adjustment` | ± | Manual stock adjustment |
| `transfer` | − source / + dest | Stock transfer |
| `return` | + | Sales return processed |
| `purchase_return` | − | Purchase return processed |
| `production` | ± | Production order complete (consume raw, add finished) |

### Unit Conversion

- Quantities stored in **base unit** in `inventories` and `inventory_movements`
- `InventoryService::convertToBaseUnit()` applies unit operator (`*` or `/`) and `operator_value`
- Sales/purchase completion validates stock in base unit before deducting

### Stock Validation

- **Sales complete**: throws if insufficient stock for any line item
- **Production complete**: requires sufficient raw material stock (BOM × qty × waste %)
- **Low stock alert**: after sales, `notifyTenant()` if total stock ≤ `product.reorder_level`

### Inventory Records

- `Inventory`: one row per `(tenant_id, product_id, warehouse_id)` with `quantity`
- `InventoryMovement`: audit trail with `type`, `reference_id`, `user_id`, `notes`

---

## Accounting Rules

### Journal Entry Integrity

- Every entry via **`AccountingService::createEntry()`** must balance: `sum(debit) === sum(credit)` (tolerance 0.0001)
- Types: `auto` (system-generated) or `manual` (user-posted)
- Manual entries: validated by `validateManualJournalLines()` before posting
- Only `type === 'manual'` entries may be deleted via `deleteManualEntry()`
- Manual entries get `JE-` reference from `DocumentNumberService` if not provided

### Standard Account Usage (Auto Postings)

**Sales invoice complete** (`SalesService`):
- Credit `4100` (Sales Revenue) — net of tax (`total_amount - tax_amount`)
- Credit `2102` (VAT Payable) — `tax_amount` when > 0
- Debit `1101` (Cash) — paid portion
- Debit `1103` (AR) — due portion
- Debit `5100` (COGS) / Credit `1104` (Inventory) — at item cost

**Purchase invoice complete** (`PurchaseService`):
- Debit `1104` (Inventory) — net of tax
- Debit `1105` (VAT Recoverable) — `tax_amount` when > 0
- Credit `1101` (Cash) — paid portion
- Credit `2101` (AP) — due portion
- Updates product `cost_price` via weighted average

**Voucher receipt** (`VoucherService`):
- Debit safe account (cash/bank)
- Credit `1103` (AR) for customer receipts, or `2101` logic inverted for payments

**Voucher payment**:
- Debit target (AP `2101` for supplier, or `other_account_id`)
- Credit safe account

**Customer/supplier balance** updated on voucher processing:
- Receipt → customer `current_balance` decrements
- Payment to supplier → supplier `current_balance` decrements

### Cost Centers

- Optional on `JournalItem` via `cost_center_id`
- Manual journal lines may assign cost centers per line

---

## Invoice & Payment Lifecycle

### Draft → Completed Pattern

Both sales and purchase follow:

1. **Create draft** — `createDraftInvoice()` — no inventory/GL impact
2. **Complete** — `completeInvoice()` — inventory + GL + status = `completed`
3. Idempotent: completing an already-completed invoice is a no-op

### Payment Status

Calculated from totals:

| Condition | Status |
|-----------|--------|
| `due_amount <= 0` | `paid` |
| `paid_amount > 0` and due remains | `partial` |
| No payment | `unpaid` |

- `due_amount = max(0, total_amount - paid_amount)`
- Credit sales increment customer `current_balance` by `due_amount`
- Credit purchases increment supplier `current_balance` by `due_amount`

### Returns

- **Sales return**: `createAndProcessReturn()` — restores stock, reverses revenue/COGS, updates customer balance
- **Purchase return**: `createAndProcessReturn()` — reduces stock, reverses inventory/AP posting
- Returns link to `original_invoice_id` when provided
- Return numbers: `RET-` / `PRET-` via `DocumentNumberService`

### Purchase Orders

- Created as `pending` — no inventory/GL until fulfilled via invoice or `fulfillPurchaseOrder()`
- PO items track `received_quantity` vs `quantity`

### Quotations

- Created as `draft` by `QuotationService` — no inventory/GL impact
- Status: `draft`, `sent`, `accepted`, `rejected`, `converted`
- `convertToInvoice()` creates a **draft** sales invoice (requires warehouse + payment method) and sets status `converted`
- Linked via `sales_invoices.quotation_id`

### Invoice Void

- Completed sales/purchase invoices may be `voided` when they have no linked returns
- Void restores/reverses stock, reverses auto journal entries by `reference_no`, and adjusts AR/AP balances
- Sales void also reverses `COGS-{invoice_no}`

### Credit Limit

- Optional `customers.credit_limit` (null/0 = unlimited)
- Enforced on sales/POS complete when `due_amount > 0`

### Inventory Costing

- On purchase complete, product `cost_price` uses **weighted average** across all warehouses (base units)

### Period Lock

- `TenantSetting::fiscal_lock_date` — posting dates on or before this date are rejected via `PeriodLockService`

### VAT

- Sales: Cr net revenue `4100` + Cr VAT Payable `2102`; Purchases: Dr net inventory `1104` + Dr VAT Recoverable `1105`
- Tax report at `tenant.reports.tax`

### Recurring Invoices

- Template with frequency (`weekly`, `bi_weekly`, `monthly`, `quarterly`)
- `recurring:generate` artisan command generates due sales invoices
- Generated invoices link via `recurring_invoice_id`

---

## Cross-Module Consistency

1. **Never update `inventories.quantity` directly** — always use `InventoryService`
2. **Never create `JournalEntry` directly from controllers** — use `AccountingService` or domain services
3. **Never assign invoice/PO/voucher numbers manually** — use `DocumentNumberService`
4. **Parent-child documents**: items belong to parent; tenant scope is on parent model
5. **Transactions**: multi-step operations (complete invoice, process voucher) wrap in `DB::transaction()`
6. **Notifications**: use `notifyTenant()` after significant business events (not raw `Notification::send` loops)

---

## CRM Business Rules

- Lead → Customer conversion sets `customers.lead_id` and lead status `converted`
- Deals may link to `lead_id` and/or `customer_id`
- Stage/probability tracked on deals for pipeline reporting

---

## HR Business Rules

- Employees belong to departments; attendance recorded per employee per date
- Payroll: `basic_salary + allowances - deductions = net_salary`
- Payroll status: `pending` or `paid`; paid payroll posts GL entry via `HrService`

---

## Manufacturing Rules

- BOM defines finished product + component lines with `quantity` and `waste_percentage`
- `BOM::estimated_cost` accessor sums component `cost_price × quantity`
- Production order completion:
  - Deducts components (with waste) from warehouse
  - Adds finished quantity to warehouse
  - Status moves to `completed`

---

## Fixed Asset Rules

- Asset code via `DocumentNumberService::nextFixedAsset()` (`FA-` prefix)
- Depreciation: straight-line method; recorded in `FixedAssetDepreciation`
- Disposal posts gain/loss to revenue/expense accounts (`4200`, `5300`)

---

## Reporting & Dashboard

- **`ReportService`**: centralized export/report queries — prefer over duplicating in controllers
- **`DashboardService`**: aggregated KPIs for tenant dashboard
- Reports filter by `TenantContext` / `TenancyTrait` automatically on parent models
