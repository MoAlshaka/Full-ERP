---
description: Core Laravel multi-tenant ERP architecture, tenancy, services, and system constraints
alwaysApply: true
---

# Full-ERP — Core Architecture

## Project Overview

Full-ERP is a **Laravel multi-tenant ERP** for a single company per tenant session. There is **no REST API** in scope. Business logic lives in **Services**; controllers stay thin. UI is Blade + AdminLTE-style tenant layout.

## Multi-Tenancy

| Concept | Implementation |
|---------|----------------|
| Tenant identity | `App\Support\TenantContext` — reads `Auth::guard('web')->user()->tenant_id` |
| Required context | `TenantContext::id()` throws if no tenant user |
| Optional context | `TenantContext::optional()` returns `null` (artisan, unauthenticated) |
| Row isolation | `App\Traits\TenancyTrait` — global scope filters `{table}.tenant_id` when context exists; auto-fills `tenant_id` on create |
| Request guard | `TenantMiddleware` (`auth` + `tenant`) — rejects users with `tenant_id === null`; calls `setPermissionsTeamId()` |
| Route prefix | `routes/web.php` — tenant routes under `tenant` middleware group |
| Admin separation | `auth:admin` guard + `SystemAdminMiddleware` — system admins have no tenant |
| Resource auth | `AuthorizesTenantResource` trait — aborts 403 if model `tenant_id` ≠ current tenant |
| Owner bypass | `Gate::before` in `AppServiceProvider` — `is_owner` users pass all abilities |

### TenancyTrait — Important Exception

**Do NOT** add `TenancyTrait` to line-item / child models that lack a `tenant_id` column:

- `SalesInvoiceItem`, `PurchaseInvoiceItem`, `JournalItem`, `BOMItem`
- `QuotationItem`, `PurchaseOrderItem`, `StockTransferItem`
- `SalesReturnItem`, `PurchaseReturnItem`

Tenancy for these is enforced through the parent document. Adding the trait causes SQL errors on eager load.

## Architecture Pattern

```
HTTP Request → Controller (validate, authorize) → Service (business logic) → Model / DB
```

- **Controllers**: `app/Http/Controllers/Tenant/` (~40 controllers)
- **Services**: `app/Services/` — all transactional and cross-module logic
- **Models**: `app/Models/` — Eloquent, relationships, casts; minimal logic
- **Security module**: `app/Modules/Security/Controllers/` — users & roles

## Key Services (Singletons in AppServiceProvider)

| Service | Role |
|---------|------|
| `DocumentNumberService` | Per-tenant sequential document numbers |
| `AccountingService` | Journal entries, reports, account lookup by code |
| `SalesService` | Sales/POS invoices, returns, GL + inventory on complete |
| `PurchaseService` | Purchase invoices, returns, POs, GL + inventory |
| `InventoryService` | Stock adjust, transfer, unit conversion, movements |
| `VoucherService` | Receipt/payment vouchers + GL |
| `RecurringInvoiceService` | Recurring templates + scheduled generation |
| `FixedAssetService` | Assets, depreciation, disposal |
| `ManufacturingService` | BOMs, production orders |
| `QuotationService` | Sales quotations |
| `ExpenseService` | Operating expenses |
| `MoneyTransferService` | Inter-account transfers |
| `StockTransferService` | Inter-warehouse transfers |
| `CrmService` | Leads, deals, conversions |
| `HrService` | Attendance, payroll |
| `ReportService` | PDF/Excel exports, aging, statements |
| `DashboardService` | Dashboard aggregates |
| `ProductService` | SKU generation, product CRUD helpers |
| `DataMigrationService` | Import/export templates |

## DocumentNumberService

**All document numbers must go through `DocumentNumberService`** — never hardcode or duplicate numbering logic.

Per-tenant prefixes (5-digit pad): `SAL-`, `POS-`, `PUR-`, `RET-`, `PRET-`, `PROD-`, `TRF-`, `RV-`/`PV-`, `QUO-`, `EXP-`, `RI-`, `PO-`, `FA-`, `JE-`.

Unique constraints are per `(tenant_id, number column)` via migrations.

## Spatie Permission — DO NOT REDESIGN

- **Teams enabled**: `config/permission.php` — `team_foreign_key` = `tenant_id`
- **Permissions**: global (name + guard only)
- **Roles**: per-tenant (`tenant_id` on roles table)
- **Team context**: `setPermissionsTeamId($tenantId)` in middleware and seeders
- **Middleware**: `permission:`, `role:`, `role_or_permission:` on controllers via `HasMiddleware`
- **Default roles** (seeded): `super-admin`, `accountant`, `salesman`
- Keep existing permission names; do not replace with custom auth

## Notifications & Queues

- **`notifyTenant()`** helper (`app/Helpers/Helper.php`) — skipped in `testing`; dispatches `NotifyTenantJob`
- **`NotifyTenantJob`** — queued; notifies all tenant users via `SystemNotification`
- **Heavy/async work** should use queues (notifications already do)
- Do not send bulk tenant notifications synchronously in request cycle

## Validation & FK Safety

- Use **`App\Rules\BelongsToTenant`** for all tenant-scoped foreign keys
- **Do NOT** use `exists:table,id` without tenant check
- Pattern: `new BelongsToTenant('customers')`, `new BelongsToTenant('products')`

## Standard Chart of Accounts

Seeded via `Database\Seeders\StandardCOASeeder::seedForTenant($tenantId)`.

Key leaf accounts used by services:

| Code | Usage |
|------|-------|
| `1101` | Cash |
| `1102` | Bank |
| `1103` | Accounts Receivable |
| `1104` | Inventory |
| `2101` | Accounts Payable |
| `4100` | Sales Revenue |
| `5100` | COGS |
| `6100` | Salaries (payroll) |

## Demo / Seeding

- `php artisan migrate:fresh --seed` — `RolesAndPermissionsSeeder` + `DemoSeeder`
- Demo tenant: domain `main`, login `admin@erp.com` / `password`
- Demo data builder: `database/seeders/Demo/DemoDatasetBuilder.php`

## Non-Negotiable Constraints

1. Preserve multi-tenant isolation on every write and FK validation
2. Keep Spatie permission system intact
3. Route all document numbers through `DocumentNumberService`
4. Put business logic in Services, not Controllers or Blade views
5. No REST API unless explicitly requested
6. Use `___()` for translatable user-facing strings (AR/EN)
7. Pagination in Blade: `->links('pagination::bootstrap-4')`
