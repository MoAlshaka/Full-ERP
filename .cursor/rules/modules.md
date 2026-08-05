---
description: ERP module map — responsibilities, controllers, services, and key models
alwaysApply: true
---

# Full-ERP — Module Map

## Sales

**Purpose**: Customer sales, POS, quotations, returns, recurring billing, delegate commissions.

| Area | Controller | Service | Key Models |
|------|------------|---------|------------|
| Sales invoices | `SalesController` | `SalesService` | `SalesInvoice`, `SalesInvoiceItem`, `Customer`, `Delegate` |
| POS | `POSController` | `SalesService` | Same as sales (`POS-` prefix) |
| Quotations | `QuotationController` | `QuotationService` | `Quotation`, `QuotationItem` |
| Sales returns | `SalesReturnController` | `SalesService` | `SalesReturn`, `SalesReturnItem` |
| Recurring invoices | `RecurringInvoiceController` | `RecurringInvoiceService` | `RecurringInvoice`, `RecurringInvoiceItem` |
| Customers | `CustomerController` | — | `Customer` |
| Delegates | `DelegateController` | — | `Delegate` |
| Sales reports | `SalesReportController`, `DelegateReportController` | `ReportService` | — |

**Reports**: sales analysis, delegate commission, customer statements.

---

## Purchase

**Purpose**: Supplier purchases, purchase orders, purchase returns.

| Area | Controller | Service | Key Models |
|------|------------|---------|------------|
| Purchase invoices | `PurchaseController` | `PurchaseService` | `PurchaseInvoice`, `PurchaseInvoiceItem`, `Supplier` |
| Purchase orders | `PurchaseOrderController` | `PurchaseService` | `PurchaseOrder`, `PurchaseOrderItem` |
| Purchase returns | `PurchaseReturnController` | `PurchaseService` | `PurchaseReturn`, `PurchaseReturnItem` |
| Suppliers | `SupplierController` | — | `Supplier` |

---

## Inventory

**Purpose**: Stock levels, movements, transfers, adjustments, product master data.

| Area | Controller | Service | Key Models |
|------|------------|---------|------------|
| Stock overview | `InventoryController` | `InventoryService` | `Inventory`, `InventoryMovement` |
| Stock adjustments | `StockAdjustmentController` | `InventoryService` | `InventoryMovement` (type: adjustment) |
| Stock transfers | `StockTransferController` | `StockTransferService` | `StockTransfer`, `StockTransferItem` |
| Products | `ProductController` | `ProductService` | `Product`, `Category`, `Brand`, `Unit` |
| Categories | `CategoryController` | — | `Category` |
| Brands | `BrandController` | — | `Brand` |
| Units | `UnitController` | — | `Unit` |
| Warehouses | `WarehouseController` | — | `Warehouse` |
| Inventory reports | `InventoryReportController` | `ReportService` | — |

**Translatable models**: `Product`, `Category`, `Brand`, `Warehouse`, `Account` (Spatie `HasTranslations`).

---

## Accounting

**Purpose**: GL, vouchers, transfers, expenses, manual journals, financial reports.

| Area | Controller | Service | Key Models |
|------|------------|---------|------------|
| Chart of accounts | `AccountingController` | `AccountingService` | `Account` |
| Journal entries | `ManualJournalController` | `AccountingService` | `JournalEntry`, `JournalItem` |
| Vouchers | `VoucherController` | `VoucherService` | `Voucher` |
| Money transfers | `MoneyTransferController` | `MoneyTransferService` | `MoneyTransfer` |
| Expenses | `ExpenseController` | `ExpenseService` | `Expense`, `ExpenseCategory` |
| Expense categories | `ExpenseCategoryController` | — | `ExpenseCategory` |
| Cost centers | `CostCenterController` | — | `CostCenter` |
| Aging reports | `AgingReportController` | `ReportService` | — |
| Statements | `StatementController` | `ReportService` | — |

**Auto journal entries** are created by Sales, Purchase, Voucher, FixedAsset, HR payroll, and MoneyTransfer services.

---

## HR

**Purpose**: Employees, departments, attendance, payroll.

| Area | Controller | Service | Key Models |
|------|------------|---------|------------|
| HR (combined) | `HRController` | `HrService` | `Employee`, `Department`, `Attendance`, `Payroll` |

Payroll processing posts salary expense to GL (`6100` / related accounts via `HrService`).

---

## CRM

**Purpose**: Lead pipeline, deals, conversion to customers.

| Area | Controller | Service | Key Models |
|------|------------|---------|------------|
| CRM | `CRMController` | `CrmService` | `Lead`, `Deal`, `Customer` |

Lead statuses: `new`, `contacted`, `interested`, `unqualified`, `converted`.  
Deal stages: `new`, `contacted`, `negotiation`, `won`, `lost`.

---

## MRP (Manufacturing)

**Purpose**: Bills of materials and production orders.

| Area | Controller | Service | Key Models |
|------|------------|---------|------------|
| BOMs & production | `MRPController` | `ManufacturingService` | `BOM`, `BOMItem`, `ProductionOrder` |

Production completion consumes raw materials (with waste %) and produces finished goods in inventory.

---

## Fixed Assets

**Purpose**: Asset register, depreciation, disposal.

| Area | Controller | Service | Key Models |
|------|------------|---------|------------|
| Fixed assets | `FixedAssetController` | `FixedAssetService` | `FixedAsset`, `FixedAssetCategory`, `FixedAssetDepreciation` |

Uses supplemental COA codes `1201`, `1202`, `4200`, `5200`, `5300` when seeded for demo.

---

## Security & Settings

| Area | Location | Notes |
|------|----------|-------|
| Users | `app/Modules/Security/Controllers/UserController` | Tenant-scoped users |
| Roles | `app/Modules/Security/Controllers/RoleController` | Per-tenant Spatie roles |
| Profile | `ProfileController` | Current user profile |
| Tenant settings | `SettingsController` | `TenantSetting` key/value store |
| Notifications | `NotificationController` | `DatabaseNotification` per tenant |
| Dashboard | `DashboardController` | `DashboardService` aggregates |

---

## Admin (System Level)

Separate from tenant ERP — manages tenants globally.

- Guard: `auth:admin`
- Controller: admin tenant management
- Model: `Admin`, `Tenant`

---

## Data Migration

- `DataMigrationService` — product/customer import-export templates
- Controller routes under tenant for import/export workflows
