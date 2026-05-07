# 🛡️ Full-Scale SaaS ERP System

[![Laravel 12](https://img.shields.io/badge/Laravel-12.x-red.svg)](https://laravel.com)
[![PHP 8.2](https://img.shields.io/badge/PHP-8.2%2B-blue.svg)](https://php.net)
[![License-MIT](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)
[![Author-LoneWolf](https://img.shields.io/badge/Author-Lone%20wolf-orange.svg)](#)

A comprehensive, multi-tenant Enterprise Resource Planning (ERP) solution designed for modern businesses. Built with a focus on scalability, security, and high-performance business automation.

## 🌟 Why this ERP?

*   **Multi-Tenancy:** Each business gets its own isolated environment.
*   **Highly Scalable:** Built on Laravel 12 with a Service Layer architecture.
*   **Audit-Ready:** Every single action is logged for security and compliance.
*   **Bilingual:** Native support for Arabic (RTL) and English (LTR).

---

## 🏗️ Core Architecture

The system follows a modular and clean architecture:
- **Service Layer:** Business logic is decoupled from Controllers for better testability.
- **Traits System:** Common functionality like `Auditable` and `TenancyTrait` are injected into models.
- **RBAC:** Fine-grained access control using Spatie Permissions.

## 🚀 Key Modules

*   **📦 Inventory & Warehouse:** Multi-warehouse management, SKU tracking, and real-time stock auditing.
*   **💰 Sales & Purchases:** Complete workflow for invoices, supplier management, and sales returns.
*   **🏦 Financial Accounting:** Dynamic Chart of Accounts, General Ledger, P&L statements, and Trial Balance.
*   **⚙️ Manufacturing (MRP):** Bill of Materials (BOM) management and automated Production Orders.
*   **🤝 CRM:** Lead tracking and a visual Sales Pipeline to manage deals efficiently.
*   **👥 Human Resources (HR):** Employee records, department management, attendance, and payroll automation.
*   **📡 POS Terminal:** A retail-ready Point of Sale interface integrated directly with inventory.

---

## 🛠️ Tech Stack

- **Backend:** Laravel 12.x (API-First, Service Layer Architecture)
- **Frontend:** AdminLTE 3 (Blade) + Vue.js
- **Database:** MySQL (Multi-tenant structure via `tenant_id`)
- **Security:** Spatie Laravel Permission (RBAC)
- **Localization:** Bilingual support (Arabic/English) with RTL support.

---

## 🏁 Getting Started

Follow these steps to set up the project locally:

### 1. Clone the repository
```bash
git clone https://github.com/your-username/Full-ERP.git
cd Full-ERP
```

### 2. Install Dependencies
```bash
composer install
npm install
```

### 3. Environment Setup
```bash
copy .env.example .env
# Update DB_DATABASE, DB_USERNAME, DB_PASSWORD in .env
```

### 4. Application Initialization
```bash
php artisan key:generate
php artisan migrate --seed
npm run build
```

### 5. Run the Server
```bash
php artisan serve
```

---

## 🔐 Default Credentials

### 🏗️ Admin Panel (Landlord - Manage Tenants)
Use this to manage companies/tenants and system settings.
- **Route:** `/admin/login`
- **Email:** `system@erp.com`
- **Password:** `password`

### 🏢 Tenant Panel (Company Level)
Use this to manage day-to-day business operations.
- **Route:** `/tenant/login`
- **Email:** `admin@erp.com` (or `admin-a@erp.com` for Test Tenant A)
- **Password:** `password`

---

## 👨‍💻 Developed By
**Lone wolf** - Passionate about building scalable enterprise solutions.

---
*Last Updated: May 2026*
