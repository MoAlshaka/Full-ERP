<!-- Main Sidebar Container -->
<aside class="main-sidebar sidebar-dark-primary sidebar-modern">
    <!-- Brand Logo -->
    <a href="{{ route('tenant.dashboard') }}" class="brand-link border-bottom-0">
        <img src="{{ asset('assets/dist/img/AdminLTELogo.png') }}" alt="Tenant Logo" class="brand-image img-circle"
            style="opacity: .9">
        <span class="brand-text font-weight-bold ml-2">ERP Portal</span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar">
        <!-- Sidebar user panel (optional) -->
        <div class="user-panel mt-3 pb-3 mb-3 d-flex align-items-center">
            <div class="image">
                @if (auth('web')->user()->avatar_url)
                    <img src="{{ auth('web')->user()->avatar_url }}" class="img-circle elevation-2 shadow-sm"
                        alt="User Image"
                        style="width: 35px; height: 35px; object-fit: cover; border: 1px solid rgba(255,255,255,0.2);">
                @else
                    <div class="img-circle elevation-2 bg-primary d-flex align-items-center justify-content-center text-white"
                        style="width: 35px; height: 35px; font-size: 14px; font-weight: 700;">
                        {{ strtoupper(substr(auth('web')->user()->name, 0, 1)) }}
                    </div>
                @endif
            </div>
            <div class="info">
                <a href="{{ route('tenant.profile.index') }}"
                    class="d-block font-weight-500">{{ auth('web')->user()->name }}</a>
            </div>
        </div>

        <!-- Sidebar Menu -->
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu"
                data-accordion="false">

                <!-- Tenant User Menu -->
                <li class="nav-item">
                    <a href="{{ route('tenant.dashboard') }}"
                        class="nav-link {{ request()->routeIs('tenant.dashboard') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-tachometer-alt"></i>
                        <p>{{ ___('Dashboard') }}</p>
                    </a>
                </li>

                <!-- Security & Access -->
                @canany(['view users', 'view roles'])
                    <li class="nav-item {{ request()->routeIs('tenant.users.*', 'tenant.roles.*') ? 'menu-open' : '' }}">
                        <a href="#"
                            class="nav-link {{ request()->routeIs('tenant.users.*', 'tenant.roles.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-shield-alt"></i>
                            <p>
                                {{ ___('Security Access') }}
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            @can('view users')
                                <li class="nav-item">
                                    <a href="{{ route('tenant.users.index') }}"
                                        class="nav-link {{ request()->routeIs('tenant.users.*') ? 'active' : '' }}">
                                        <i class="fas fa-users nav-icon"></i>
                                        <p>{{ ___('User Management') }}</p>
                                    </a>
                                </li>
                            @endcan

                            @can('view roles')
                                <li class="nav-item">
                                    <a href="{{ route('tenant.roles.index') }}"
                                        class="nav-link {{ request()->routeIs('tenant.roles.*') ? 'active' : '' }}">
                                        <i class="fas fa-user-shield nav-icon"></i>
                                        <p>{{ ___('System Roles') }}</p>
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </li>
                @endcanany
                <!-- Inventory Menu -->
                @can('view inventory')
                    <li class="nav-item {{ request()->routeIs('tenant.units.*', 'tenant.categories.*', 'tenant.brands.*', 'tenant.warehouses.*', 'tenant.products.*', 'tenant.inventory.*', 'tenant.transfers.*', 'tenant.adjustments.*') ? 'menu-open' : '' }}">
                        <a href="#"
                            class="nav-link {{ request()->routeIs('tenant.units.*', 'tenant.categories.*', 'tenant.brands.*', 'tenant.warehouses.*', 'tenant.products.*', 'tenant.inventory.*', 'tenant.transfers.*', 'tenant.adjustments.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-boxes"></i>
                            <p>
                                {{ ___('Inventory') }}
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ route('tenant.units.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.units.*') ? 'active' : '' }}">
                                    <i class="fas fa-balance-scale nav-icon"></i>
                                    <p>{{ ___('Units') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.categories.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.categories.*') ? 'active' : '' }}">
                                    <i class="fas fa-sitemap nav-icon"></i>
                                    <p>{{ ___('Categories') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.brands.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.brands.*') ? 'active' : '' }}">
                                    <i class="fas fa-tags nav-icon"></i>
                                    <p>{{ ___('Brands') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.warehouses.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.warehouses.*') ? 'active' : '' }}">
                                    <i class="fas fa-warehouse nav-icon"></i>
                                    <p>{{ ___('Warehouses') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.products.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.products.*') && !request()->routeIs('tenant.products.barcode.print') ? 'active' : '' }}">
                                    <i class="fas fa-box nav-icon"></i>
                                    <p>{{ ___('Products') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.products.barcode.print') }}"
                                    class="nav-link {{ request()->routeIs('tenant.products.barcode.print') ? 'active' : '' }}">
                                    <i class="fas fa-barcode nav-icon"></i>
                                    <p>{{ ___('Barcode Printing') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.inventory.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.inventory.index') ? 'active' : '' }}">
                                    <i class="fas fa-cubes nav-icon"></i>
                                    <p>{{ ___('Stock Management') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.inventory.audit') }}"
                                    class="nav-link {{ request()->routeIs('tenant.inventory.audit') ? 'active' : '' }}">
                                    <i class="fas fa-clipboard-check nav-icon"></i>
                                    <p>{{ ___('Stock Audit') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.adjustments.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.adjustments.*') ? 'active' : '' }}">
                                    <i class="fas fa-sliders-h nav-icon"></i>
                                    <p>{{ ___('Stock Adjustments') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.transfers.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.transfers.*') ? 'active' : '' }}">
                                    <i class="fas fa-exchange-alt nav-icon"></i>
                                    <p>{{ ___('Stock Transfers') }}</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                @endcan
                <!-- Purchases Menu -->
                @can('view purchases')
                    <li class="nav-item {{ request()->routeIs('tenant.suppliers.*', 'tenant.purchases.*', 'tenant.purchase-returns.*', 'tenant.purchase-orders.*') ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ request()->routeIs('tenant.suppliers.*', 'tenant.purchases.*', 'tenant.purchase-returns.*', 'tenant.purchase-orders.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-shopping-cart"></i>
                            <p>
                                {{ ___('Purchases') }}
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ route('tenant.purchases.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.purchases.*') ? 'active' : '' }}">
                                    <i class="fas fa-file-invoice nav-icon"></i>
                                    <p>{{ ___('Purchase Invoices') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.purchase-orders.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.purchase-orders.*') ? 'active' : '' }}">
                                    <i class="fas fa-clipboard-list nav-icon"></i>
                                    <p>{{ ___('Purchase Orders') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.purchase-returns.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.purchase-returns.*') ? 'active' : '' }}">
                                    <i class="fas fa-undo nav-icon"></i>
                                    <p>{{ ___('Purchase Returns') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.suppliers.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.suppliers.*') ? 'active' : '' }}">
                                    <i class="fas fa-truck nav-icon"></i>
                                    <p>{{ ___('Suppliers') }}</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                @endcan
                <!-- Manufacturing Module -->
                @can('view boms')
                    <li class="nav-item {{ request()->routeIs('tenant.mrp.*') ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ request()->routeIs('tenant.mrp.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-industry"></i>
                            <p>
                                {{ ___('Manufacturing') }}
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ route('tenant.mrp.boms.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.mrp.boms.*') ? 'active' : '' }}">
                                    <i class="fas fa-list-ol nav-icon"></i>
                                    <p>{{ ___('Bill of Materials') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.mrp.production.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.mrp.production.*') ? 'active' : '' }}">
                                    <i class="fas fa-microchip nav-icon"></i>
                                    <p>{{ ___('Production Orders') }}</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                @endcan

                <!-- CRM Module -->
                @can('view leads')
                    <li class="nav-item {{ request()->routeIs('tenant.crm.*') ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ request()->routeIs('tenant.crm.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-bullseye"></i>
                            <p>
                                {{ ___('CRM') }}
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ route('tenant.crm.leads.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.crm.leads.index') ? 'active' : '' }}">
                                    <i class="fas fa-id-card nav-icon"></i>
                                    <p>{{ ___('Leads') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.crm.pipeline') }}"
                                    class="nav-link {{ request()->routeIs('tenant.crm.pipeline') ? 'active' : '' }}">
                                    <i class="fas fa-stream nav-icon"></i>
                                    <p>{{ ___('Sales Pipeline') }}</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                @endcan

                @can('view sales')
                    <li
                        class="nav-item {{ request()->routeIs('tenant.sales.*', 'tenant.customers.*', 'tenant.delegates.*', 'tenant.sales-returns.*', 'tenant.pos.*', 'tenant.quotations.*', 'tenant.recurring-invoices.*') ? 'menu-open' : '' }}">
                        <a href="#"
                            class="nav-link {{ request()->routeIs('tenant.sales.*', 'tenant.customers.*', 'tenant.delegates.*', 'tenant.sales-returns.*', 'tenant.pos.*', 'tenant.quotations.*', 'tenant.recurring-invoices.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-cash-register"></i>
                            <p>
                                {{ ___('Sales') }}
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            @can('view quotations')
                            <li class="nav-item">
                                <a href="{{ route('tenant.quotations.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.quotations.*') ? 'active' : '' }}">
                                    <i class="fas fa-file-invoice-dollar nav-icon"></i>
                                    <p>{{ ___('Quotations') }}</p>
                                </a>
                            </li>
                            @endcan
                            <li class="nav-item">
                                <a href="{{ route('tenant.sales.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.sales.*') ? 'active' : '' }}">
                                    <i class="fas fa-file-invoice nav-icon"></i>
                                    <p>{{ ___('Sales Invoices') }}</p>
                                </a>
                            </li>
                            @can('view recurring invoices')
                                <li class="nav-item">
                                    <a href="{{ route('tenant.recurring-invoices.index') }}"
                                        class="nav-link {{ request()->routeIs('tenant.recurring-invoices.*') ? 'active' : '' }}">
                                        <i class="fas fa-sync-alt nav-icon"></i>
                                        <p>{{ ___('Recurring Invoices') }}</p>
                                    </a>
                                </li>
                            @endcan
                            <li class="nav-item">
                                <a href="{{ route('tenant.customers.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.customers.*') ? 'active' : '' }}">
                                    <i class="fas fa-users nav-icon"></i>
                                    <p>{{ ___('Customers') }}</p>
                                </a>
                            </li>
                            @can('view delegates')
                            <li class="nav-item">
                                <a href="{{ route('tenant.delegates.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.delegates.*') ? 'active' : '' }}">
                                    <i class="fas fa-user-tie nav-icon"></i>
                                    <p>{{ ___('Sales Delegates') }}</p>
                                </a>
                            </li>
                            @endcan
                            @can('view sales returns')
                            <li class="nav-item">
                                <a href="{{ route('tenant.sales-returns.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.sales-returns.*') ? 'active' : '' }}">
                                    <i class="fas fa-undo nav-icon"></i>
                                    <p>{{ ___('Sales Returns') }}</p>
                                </a>
                            </li>
                            @endcan
                            @can('manage pos')
                                <li class="nav-item">
                                    <a href="{{ route('tenant.pos.index') }}"
                                        class="nav-link {{ request()->routeIs('tenant.pos.index') ? 'active' : '' }}">
                                        <i class="fas fa-tv nav-icon"></i>
                                        <p>{{ ___('POS (Terminal)') }}</p>
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </li>
                @endcan

                @can('view employees')
                    <li class="nav-item {{ request()->routeIs('tenant.hr.*') ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ request()->routeIs('tenant.hr.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-users-cog"></i>
                            <p>
                                {{ ___('Human Resources') }}
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ route('tenant.hr.departments.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.hr.departments.index') ? 'active' : '' }}">
                                    <i class="fas fa-sitemap nav-icon"></i>
                                    <p>{{ ___('Departments') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.hr.employees.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.hr.employees.index') ? 'active' : '' }}">
                                    <i class="fas fa-user-tie nav-icon"></i>
                                    <p>{{ ___('Employees') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.hr.attendance.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.hr.attendance.index') ? 'active' : '' }}">
                                    <i class="fas fa-calendar-check nav-icon"></i>
                                    <p>{{ ___('Attendance') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.hr.payroll.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.hr.payroll.index') ? 'active' : '' }}">
                                    <i class="fas fa-money-check-alt nav-icon"></i>
                                    <p>{{ ___('Payroll') }}</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                @endcan

                @can('view coa')
                    <li
                        class="nav-item {{ request()->routeIs('tenant.accounting.*', 'tenant.journal.*', 'tenant.cost-centers.*', 'tenant.vouchers.*', 'tenant.money-transfers.*', 'tenant.expense-categories.*', 'tenant.expenses.*') ? 'menu-open' : '' }}">
                        <a href="#"
                            class="nav-link {{ request()->routeIs('tenant.accounting.*', 'tenant.journal.*', 'tenant.cost-centers.*', 'tenant.vouchers.*', 'tenant.money-transfers.*', 'tenant.expense-categories.*', 'tenant.expenses.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-calculator"></i>
                            <p>
                                {{ ___('Accounting') }}
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ route('tenant.accounting.coa') }}"
                                    class="nav-link {{ request()->routeIs('tenant.accounting.coa') ? 'active' : '' }}">
                                    <i class="fas fa-sitemap nav-icon"></i>
                                    <p>{{ ___('Chart of Accounts') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.accounting.mappings.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.accounting.mappings.*') ? 'active' : '' }}">
                                    <i class="fas fa-link nav-icon"></i>
                                    <p>{{ ___('Account Mappings') }}</p>
                                </a>
                            </li>
                            @can('view expenses')
                            <li class="nav-item">
                                <a href="{{ route('tenant.expense-categories.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.expense-categories.*') ? 'active' : '' }}">
                                    <i class="fas fa-tags nav-icon"></i>
                                    <p>{{ ___('Expense Categories') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.expenses.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.expenses.*') ? 'active' : '' }}">
                                    <i class="fas fa-money-bill-wave nav-icon text-danger"></i>
                                    <p>{{ ___('Expenses') }}</p>
                                </a>
                            </li>
                            @endcan
                            @can('view ledger')
                            <li class="nav-item">
                                <a href="{{ route('tenant.accounting.ledger') }}"
                                    class="nav-link {{ request()->routeIs('tenant.accounting.ledger') ? 'active' : '' }}">
                                    <i class="fas fa-book nav-icon"></i>
                                    <p>{{ ___('General Ledger') }}</p>
                                </a>
                            </li>
                            @endcan
                            <li class="nav-item">
                                <a href="{{ route('tenant.cost-centers.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.cost-centers.*') ? 'active' : '' }}">
                                    <i class="fas fa-bullseye nav-icon"></i>
                                    <p>{{ ___('Cost Centers') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.journal.index') }}"
                                    class="nav-link {{ request()->routeIs('tenant.journal.*') ? 'active' : '' }}">
                                    <i class="fas fa-pen-alt nav-icon"></i>
                                    <p>{{ ___('Journal Entries') }}</p>
                                </a>
                            </li>
                            @can('view reports')
                            <li class="nav-item">
                                <a href="{{ route('tenant.accounting.profit-loss') }}"
                                    class="nav-link {{ request()->routeIs('tenant.accounting.profit-loss') ? 'active' : '' }}">
                                    <i class="fas fa-chart-line nav-icon"></i>
                                    <p>{{ ___('Profit & Loss') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.accounting.balance-sheet') }}"
                                    class="nav-link {{ request()->routeIs('tenant.accounting.balance-sheet') ? 'active' : '' }}">
                                    <i class="fas fa-balance-scale nav-icon"></i>
                                    <p>{{ ___('Balance Sheet') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.accounting.cash-flow') }}"
                                    class="nav-link {{ request()->routeIs('tenant.accounting.cash-flow') ? 'active' : '' }}">
                                    <i class="fas fa-water nav-icon"></i>
                                    <p>{{ ___('Cash Flow') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.accounting.trial-balance') }}"
                                    class="nav-link {{ request()->routeIs('tenant.accounting.trial-balance') ? 'active' : '' }}">
                                    <i class="fas fa-file-invoice-dollar nav-icon"></i>
                                    <p>{{ ___('Trial Balance') }}</p>
                                </a>
                            </li>
                            @endcan
                            @can('create voucher')
                                <li class="nav-item">
                                    <a href="{{ route('tenant.vouchers.index') }}"
                                        class="nav-link {{ request()->routeIs('tenant.vouchers.*') ? 'active' : '' }}">
                                        <i class="fas fa-money-bill-wave nav-icon"></i>
                                        <p>{{ ___('Vouchers & Payments') }}</p>
                                    </a>
                                </li>
                            @endcan
                            @can('create transfer')
                                <li class="nav-item">
                                    <a href="{{ route('tenant.money-transfers.index') }}"
                                        class="nav-link {{ request()->routeIs('tenant.money-transfers.*') ? 'active' : '' }}">
                                        <i class="fas fa-exchange-alt nav-icon"></i>
                                        <p>{{ ___('Internal Transfers') }}</p>
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </li>
                @endcan

                @can('view reports')
                    <li class="nav-item {{ request()->routeIs('tenant.reports.*') ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ request()->routeIs('tenant.reports.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-chart-bar"></i>
                            <p>
                                {{ ___('Reports') }}
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ route('tenant.reports.delegates-commission') }}"
                                    class="nav-link {{ request()->routeIs('tenant.reports.delegates-commission') ? 'active' : '' }}">
                                    <i class="fas fa-user-tie nav-icon"></i>
                                    <p>{{ ___('Commission Report') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.reports.customer-statement') }}"
                                    class="nav-link {{ request()->routeIs('tenant.reports.customer-statement') ? 'active' : '' }}">
                                    <i class="fas fa-file-invoice nav-icon"></i>
                                    <p>{{ ___('Customer Statement') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.reports.supplier-statement') }}"
                                    class="nav-link {{ request()->routeIs('tenant.reports.supplier-statement') ? 'active' : '' }}">
                                    <i class="fas fa-file-alt nav-icon"></i>
                                    <p>{{ ___('Supplier Statement') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.reports.aging-receivable') }}"
                                    class="nav-link {{ request()->routeIs('tenant.reports.aging-receivable') ? 'active' : '' }}">
                                    <i class="fas fa-hourglass-half nav-icon"></i>
                                    <p>{{ ___('A/R Aging') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.reports.aging-payable') }}"
                                    class="nav-link {{ request()->routeIs('tenant.reports.aging-payable') ? 'active' : '' }}">
                                    <i class="fas fa-hourglass-end nav-icon"></i>
                                    <p>{{ ___('A/P Aging') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.reports.inventory-movement') }}"
                                    class="nav-link {{ request()->routeIs('tenant.reports.inventory-movement') ? 'active' : '' }}">
                                    <i class="fas fa-boxes nav-icon"></i>
                                    <p>{{ ___('Inventory Movement') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.reports.sales-analysis') }}"
                                    class="nav-link {{ request()->routeIs('tenant.reports.sales-analysis') ? 'active' : '' }}">
                                    <i class="fas fa-chart-pie nav-icon"></i>
                                    <p>{{ ___('Sales Analysis') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant.reports.tax') }}"
                                    class="nav-link {{ request()->routeIs('tenant.reports.tax') ? 'active' : '' }}">
                                    <i class="fas fa-percent nav-icon"></i>
                                    <p>{{ ___('Tax Report') }}</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                @endcan

                @can('view fixed assets')
                    <li class="nav-item {{ request()->routeIs('tenant.fixed-assets.*') ? 'menu-open' : '' }}">
                        <a href="{{ route('tenant.fixed-assets.index') }}"
                            class="nav-link {{ request()->routeIs('tenant.fixed-assets.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-building"></i>
                            <p>{{ ___('Fixed Assets') }}</p>
                        </a>
                    </li>
                @endcan

                <!-- System Settings -->
                @can('manage settings')
                    <li class="nav-item">
                        <a href="{{ route('tenant.settings.index') }}"
                            class="nav-link {{ request()->routeIs('tenant.settings.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-cogs"></i>
                            <p>{{ ___('System Settings') }}</p>
                        </a>
                    </li>
                @endcan
            </ul>
        </nav>
        <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
</aside>
