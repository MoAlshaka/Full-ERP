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
*   **Role-Based Access Control:** Fine-grained permissions for each module.

---

## 🏗️ Core Architecture

The system follows a modular and clean architecture:
- **Service Layer:** Business logic is decoupled from Controllers for better testability.
- **Traits System:** Common functionality like `Auditable` and `TenancyTrait` are injected into models.
- **RBAC:** Fine-grained access control using Spatie Permissions.
- **Middleware Protection:** Each controller has specific permission middleware.

---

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
php artisan migrate:fresh --seed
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

## 📚 User Guide

### 🎯 System Overview

The ERP system is divided into two main levels:

1. **Admin Panel (Landlord):** For managing multiple tenants/companies
2. **Tenant Panel:** For managing individual company operations

### 🔑 Roles and Permissions

The system uses a role-based access control (RBAC) system with the following roles:

#### Admin Panel Roles:
- **Super Admin:** Full access to all system features and tenant management

#### Tenant Panel Roles:
- **Super Admin:** Full access to all tenant features
- **Accountant:** Access to accounting, financial reports, and expense management
- **Sales Manager:** Access to sales, customers, quotations, and POS
- **Purchase Manager:** Access to purchases, suppliers, and purchase orders
- **Inventory Manager:** Access to inventory, warehouses, products, and stock management
- **HR Manager:** Access to employee management, departments, attendance, and payroll
- **Production Manager:** Access to BOMs and production orders

### 📦 Module Details

#### 1. Inventory Management

**Features:**
- Multi-warehouse management
- Product and SKU tracking
- Category and brand management
- Unit of measurement management
- Stock adjustments and transfers
- Stock auditing and movement tracking

**Permissions:**
- `view inventory` - View inventory pages
- `manage products` - Create, edit, delete products
- `manage categories` - Manage product categories
- `manage brands` - Manage product brands
- `manage warehouses` - Manage warehouses
- `manage units` - Manage units of measurement
- `adjust stock` - Create stock adjustments
- `edit stock adjustment` - Edit stock adjustments
- `delete stock adjustment` - Delete stock adjustments
- `transfer stock` - Transfer stock between warehouses
- `audit stock` - Audit stock

**How to Use:**
1. Navigate to Inventory → Products to add new products
2. Set up categories and brands for better organization
3. Create warehouses to store products in different locations
4. Use stock adjustments to correct inventory levels
5. Transfer stock between warehouses as needed

#### 2. Sales Management

**Features:**
- Sales invoice creation and management
- Customer management
- Sales returns processing
- Quotations management
- Sales delegates management
- POS (Point of Sale) terminal

**Permissions:**
- `view sales` - View sales pages
- `create sale` - Create new sales
- `edit sale` - Edit existing sales
- `delete sale` - Delete sales
- `manage sales` - Full sales management
- `view sales returns` - View sales returns
- `create sales returns` - Create sales returns
- `edit sales returns` - Edit sales returns
- `delete sales returns` - Delete sales returns
- `view quotations` - View quotations
- `create quotations` - Create quotations
- `edit quotations` - Edit quotations
- `delete quotations` - Delete quotations
- `manage customers` - Manage customers
- `manage pos` - Manage POS operations
- `view delegates` - View sales delegates
- `create delegates` - Create sales delegates
- `edit delegates` - Edit sales delegates
- `delete delegates` - Delete sales delegates

**How to Use:**
1. Add customers in the Customers section
2. Create sales invoices with products and pricing
3. Process sales returns when needed
4. Create quotations for potential sales
5. Manage sales delegates and their commissions
6. Use POS for retail sales

#### 3. Purchase Management

**Features:**
- Purchase invoice creation and management
- Supplier management
- Purchase returns processing
- Purchase order management

**Permissions:**
- `view purchases` - View purchases pages
- `create purchase` - Create new purchases
- `edit purchase` - Edit existing purchases
- `delete purchase` - Delete purchases
- `view purchase returns` - View purchase returns
- `create purchase returns` - Create purchase returns
- `edit purchase returns` - Edit purchase returns
- `delete purchase returns` - Delete purchase returns
- `manage suppliers` - Manage suppliers
- `manage purchase orders` - Manage purchase orders

**How to Use:**
1. Add suppliers in the Suppliers section
2. Create purchase orders to order from suppliers
3. Receive purchase invoices when goods arrive
4. Process purchase returns for defective items

#### 4. Financial Accounting

**Features:**
- Chart of Accounts management
- General Ledger
- Trial Balance
- Profit & Loss Statement
- Balance Sheet
- Cash Flow Statement
- Voucher management
- Money transfers
- Expense management
- Cost center management
- Manual journal entries

**Permissions:**
- `view coa` - View Chart of Accounts
- `view ledger` - View General Ledger
- `view reports` - View financial reports
- `create voucher` - Create vouchers
- `edit voucher` - Edit vouchers
- `delete voucher` - Delete vouchers
- `create transfer` - Create money transfers
- `edit transfer` - Edit money transfers
- `delete transfer` - Delete money transfers
- `manage accounting` - Manage accounting operations
- `view expenses` - View expenses
- `create expenses` - Create expenses
- `edit expenses` - Edit expenses
- `delete expenses` - Delete expenses
- `view executive dashboard` - View executive dashboard

**How to Use:**
1. Set up Chart of Accounts with account types
2. Create vouchers for financial transactions
3. Record money transfers between accounts
4. Track expenses by category
5. Generate financial reports (P&L, Balance Sheet, etc.)
6. Use cost centers for expense tracking

#### 5. Manufacturing (MRP)

**Features:**
- Bill of Materials (BOM) management
- Production order management
- Production tracking

**Permissions:**
- `view boms` - View Bills of Materials
- `manage boms` - Manage Bills of Materials
- `view production` - View production orders
- `manage production` - Manage production orders

**How to Use:**
1. Create Bills of Materials for products
2. Create production orders to manufacture products
3. Track production progress
4. Complete production orders to update inventory

#### 6. CRM (Customer Relationship Management)

**Features:**
- Lead management
- Sales pipeline visualization
- Deal management

**Permissions:**
- `view leads` - View leads
- `manage leads` - Manage leads
- `view pipeline` - View sales pipeline
- `manage deals` - Manage deals

**How to Use:**
1. Add leads to the system
2. Move leads through the sales pipeline
3. Convert leads to deals
4. Track deal progress

#### 7. Human Resources (HR)

**Features:**
- Employee management
- Department management
- Attendance tracking
- Payroll management

**Permissions:**
- `view employees` - View employees
- `manage employees` - Manage employees
- `manage departments` - Manage departments
- `manage attendance` - Manage attendance
- `manage payroll` - Manage payroll

**How to Use:**
1. Add employees to the system
2. Create departments to organize employees
3. Track employee attendance
4. Process payroll

#### 8. Fixed Assets

**Features:**
- Fixed asset management
- Asset depreciation tracking
- Asset categories

**Permissions:**
- `view fixed assets` - View fixed assets
- `create fixed assets` - Create fixed assets
- `edit fixed assets` - Edit fixed assets
- `delete fixed assets` - Delete fixed assets

**How to Use:**
1. Add fixed assets to the system
2. Track asset depreciation
3. Manage asset categories

#### 9. Recurring Invoices

**Features:**
- Recurring invoice management
- Automated billing

**Permissions:**
- `view recurring invoices` - View recurring invoices
- `create recurring invoices` - Create recurring invoices
- `edit recurring invoices` - Edit recurring invoices
- `delete recurring invoices` - Delete recurring invoices

**How to Use:**
1. Create recurring invoices for regular billing
2. Set up billing frequency
3. Manage recurring invoice schedules

#### 10. Reports

**Features:**
- Sales reports
- Inventory reports
- Delegate reports
- Aging reports
- Financial statements

**Permissions:**
- `view reports` - View reports

**How to Use:**
1. Navigate to Reports section
2. Select the desired report type
3. Filter by date range and other criteria
4. Export reports as needed

### 🔧 Settings

**Features:**
- System configuration
- Company settings
- User management
- Role management

**Permissions:**
- `manage settings` - Manage system settings
- `view users` - View users
- `create users` - Create users
- `edit users` - Edit users
- `delete users` - Delete users
- `view roles` - View roles
- `create roles` - Create roles
- `edit roles` - Edit roles
- `delete roles` - Delete roles

**How to Use:**
1. Navigate to Settings
2. Configure company information
3. Manage users and roles
4. Set up system preferences

---

## 🎯 Best Practices

1. **Always use proper permissions:** Ensure users have the right permissions for their roles
2. **Keep inventory accurate:** Regularly audit stock and make adjustments
3. **Track expenses:** Use expense categories and cost centers for better reporting
4. **Regular backups:** Keep regular database backups
5. **Use proper workflows:** Follow the sales → invoice → payment workflow
6. **Monitor reports:** Regularly review financial and operational reports

---

## 🐛 Troubleshooting

### Common Issues:

1. **Permission denied errors:**
   - Check if the user has the required permissions
   - Assign the correct role to the user

2. **Stock not updating:**
   - Check if stock adjustments were completed
   - Verify warehouse assignments

3. **Financial reports not showing data:**
   - Ensure vouchers are created correctly
   - Check if accounts are properly set up

4. **Login issues:**
   - Verify credentials are correct
   - Check if the user account is active
   - Ensure the tenant is active

---

## 📞 Support

For support and questions, please contact:
- **Email:** support@erp.com
- **GitHub Issues:** https://github.com/your-username/Full-ERP/issues

---

## 👨‍💻 Developed By
**Lone wolf** - Passionate about building scalable enterprise solutions.

---
*Last Updated: May 2026*
