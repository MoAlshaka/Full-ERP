# SaaS ERP System - Project Plan & Documentation

This document contains the roadmap and technical specifications for the Full-Scale ERP system.

## 🏗️ System Architecture
- **Backend:** Laravel (API-first, Service Layer).
- **Frontend:** AdminLTE (Blade) + Vue.js (Future: React.js).
- **Database:** Multi-tenant structure (MySQL).
- **Tenant Isolation:** Every table MUST include a `tenant_id` column.

## 🚀 Development Phases

### Phase 2: Inventory, Sales & Purchases (COMPLETED)
- **📦 Inventory:** Multi-warehouse support, SKU generation, Stock tracking.
- **💰 Sales & Purchases:** Invoices, Suppliers/Customers, Payments.
- **🔐 Audit Trail (CORE):** Track all changes (Who, What, When) for every record.
- **📊 Data Management:** Import/Export (Excel) for Products & Customers.

### Phase 3: RBAC & Infrastructure (COMPLETED)
- **🗄️ Database:** Transitioned from SQLite to MySQL for performance and stability.
- **🔐 RBAC (Role-Based Access Control):** Integrated Spatie Laravel Permission.
- **🛡️ Security:** Granular permissions (view, create, edit, delete) for all ERP modules.
- **👑 Super Admin:** Automatic creation of a tenant owner with full system access.

### Phase 4: Accounting & Treasury (COMPLETED)
- **📖 General Ledger:** Chart of Accounts, Journal Entries, P&L.
- **🏦 Treasury:** Cash boxes, Bank accounts, Internal money transfers.
- **🧾 سندات القبض والصرف:** Proper documentation for every penny.

### Phase 5: CRM & HR (COMPLETED)
- **CRM:** Leads management, Deals pipeline, Success probability, Customer history.
- **HR:** Departments, Employee records, Attendance, Payroll automation.

### Phase 6: Manufacturing (MRP) (COMPLETED)
- **⚙️ BOM (Bill of Materials):** Item components recipe with waste tracking.
- **🏗️ Production Orders:** Automation of manufacturing with labor cost calculation.

### Phase 7: Final Polish & POS (COMPLETED)
- **📊 Advanced Dashboard:** Interactive charts (Chart.js), stats, and activity feed.
- **⚙️ System Settings:** Company profile and currency management (EGP).
- **📡 POS Integration:** Retail point of sale terminal.

---

## 🛠️ Technical Design Rules
1. **Tenant Isolation:** Always indexed, multi-tenancy via `tenant_id` and Spatie Teams.
2. **Global Scopes:** Use `TenancyTrait` to filter by `tenant_id` globally.
3. **Audit Logging:** Every critical model must use an `Auditable` trait.
4. **Services:** Business logic should live in Service classes, not Controllers.
5. **Permissions:** Use `@can` in Blade and `$this->middleware('permission:...')` in Controllers.

---
*Last Updated: April 20, 2026*
