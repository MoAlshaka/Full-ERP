---
description: Laravel ERP coding standards — controllers, services, validation, naming, and Blade conventions
alwaysApply: true
---

# Full-ERP — Coding Standards

## General Principles

- **SOLID / DRY / Clean architecture** — one reason to change per class
- **Minimal scope** — smallest correct diff; no unrelated refactors
- **Match existing conventions** — read surrounding code before adding new patterns
- **No business logic in controllers or Blade views**
- **No REST API** unless explicitly requested

---

## Controller Rules

### Responsibilities (only)

1. Authorize via middleware (`permission:`, `role:`) using `HasMiddleware`
2. Validate request input
3. Call one or more Service methods
4. Return view redirect/JSON response with flash message

### Pattern

```php
public function store(Request $request)
{
    $request->validate([
        'customer_id' => ['required', new BelongsToTenant('customers')],
        'warehouse_id' => ['required', new BelongsToTenant('warehouses')],
        'items.*.product_id' => ['required', new BelongsToTenant('products')],
    ]);

    $invoice = $this->salesService->createDraftInvoice($request->validated(), TenantContext::id());
    $this->salesService->completeInvoice($invoice);

    return redirect()->route('tenant.sales.show', $invoice)
        ->with('success', ___('Invoice created successfully.'));
}
```

### Do NOT in Controllers

- Raw `DB::transaction()` for business workflows
- Direct inventory or journal manipulation
- Eloquent queries for reports (use `ReportService` / `DashboardService`)
- `exists:table,column` validation without tenant scope

---

## Service Rules

### Structure

- Location: `app/Services/{Name}Service.php`
- Inject dependencies via constructor (Laravel container)
- Public methods = use cases; `protected` helpers for internal steps
- Use `TenantContext::id()` or accept `?int $tenantId = null` parameter for seeders/tests

### Transactions

Wrap multi-step mutations:

```php
return DB::transaction(function () use ($data, $tenantId) {
    // create parent → items → side effects
});
```

### Side Effects Order (typical complete-invoice flow)

1. Validate preconditions (stock, status)
2. Update inventory
3. Update entity balances (customer/supplier)
4. Post journal entry
5. Update document status
6. `notifyTenant()` (queued)

### Registering Services

Singletons registered in `AppServiceProvider::register()` when shared state or performance matters.

---

## Validation

| Rule | Usage |
|------|-------|
| `BelongsToTenant` | All tenant FK fields — `new BelongsToTenant('table_name')` |
| Spatie middleware | Route/controller level permissions |
| Form requests | Use when validation is large/reused; otherwise inline `$request->validate()` |

**Never** use `Rule::exists()` alone for tenant tables.

---

## Models

- Use `$guarded = ['id']` or `$fillable` consistently with siblings
- **`TenancyTrait`** on models with `tenant_id` column only
- **Auditable** trait where audit log is needed (follow existing models)
- **HasTranslations** for translatable name fields (`name` as JSON `ar`/`en`)
- Relationships: explicit return types; match existing naming (`invoice()`, `items()`)
- Line-item models: no `TenancyTrait`

---

## Naming Conventions

| Item | Convention | Example |
|------|------------|---------|
| Services | `{Domain}Service` | `SalesService` |
| Controllers | `{Entity}Controller` | `PurchaseController` |
| Routes | `tenant.{module}.{action}` | `tenant.sales.index` |
| Permissions | lowercase verb + noun | `create sale`, `view reports` |
| Document columns | `{type}_no` or `reference_no` | `invoice_no`, `voucher_no` |
| Translation helper | `___('Key')` | Used in services, controllers, Blade |
| Migrations | descriptive snake_case | `add_reorder_level_to_products_table` |

---

## Blade / UI

- Extend `tenant.layouts.master`
- Use `@can('permission name')` for action buttons — no permission checks via raw role names in views
- **No Eloquent queries in views** — pass data from controller
- Pagination: `{{ $items->links('pagination::bootstrap-4') }}` inside centered footer
- Reuse existing components: `card-modern`, `btn-modern-primary`, sidebar structure
- User-facing strings via `___()` for i18n (AR/EN in `resources/lang/`)

---

## Helpers & Jobs

- `notifyTenant($tenantId, $title, $message, $url, $type)` — tenant-wide notifications
- `___($key)` — translation helper
- Jobs implement `ShouldQueue` for async work

---

## Database & Seeders

- Factories: provide `forTenant(int $tenantId)` state when model is tenant-scoped
- Seeders: authenticate demo user + `setPermissionsTeamId()` before service-based seeding
- Use Services in seeders (not raw inserts) to respect business rules
- `StandardCOASeeder::seedForTenant($id)` for chart of accounts

---

## Testing

- Feature tests in `tests/Feature/` — use factories + tenant context
- `RefreshDatabase` — tests do not run full `DemoSeeder` by default
- Assert service behavior, not just HTTP 200

---

## What to Avoid

```php
// BAD — business logic in controller
public function store(Request $request) {
    Inventory::where(...)->decrement('quantity', $qty);
    JournalEntry::create([...]);
}

// BAD — hardcoded document number
'invoice_no' => 'INV-001'

// BAD — exists without tenant
'customer_id' => 'required|exists:customers,id'

// BAD — TenancyTrait on line items
class SalesInvoiceItem extends Model {
    use TenancyTrait; // table has no tenant_id
}

// BAD — synchronous bulk notifications
foreach ($users as $user) {
    $user->notify(new SystemNotification(...));
}
```

---

## File Placement Guide

| Add… | Location |
|------|----------|
| New business workflow | `app/Services/` |
| New tenant page | `app/Http/Controllers/Tenant/` + `resources/views/tenant/` |
| New permission | `RolesAndPermissionsSeeder` + controller middleware |
| New document type number | `DocumentNumberService` + migration unique index |
| New tenant model | `app/Models/` + migration with `tenant_id` + `TenancyTrait` |
| New validation rule | `app/Rules/` |
