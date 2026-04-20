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
        <div class="user-panel mt-3 pb-3 mb-3 d-flex">
            <div class="image">
                <img src="{{ asset('assets/dist/img/user2-160x160.jpg') }}" class="img-circle elevation-2" alt="User Image">
            </div>
            <div class="info">
                <a href="#" class="d-block">{{ auth('web')->user()->name }}</a>
            </div>
        </div>

        <!-- Sidebar Menu -->
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu"
                data-accordion="false">
                
                <!-- Tenant User Menu -->
                <li class="nav-item">
                    <a href="{{ route('tenant.dashboard') }}" class="nav-link {{ request()->routeIs('tenant.dashboard') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-tachometer-alt"></i>
                        <p>{{ ___('Dashboard') }}</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('tenant.users.index') }}" class="nav-link {{ request()->routeIs('tenant.users.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-users"></i>
                        <p>{{ ___('User Management') }}</p>
                    </a>
                </li>
                
                <!-- Inventory Menu -->
                <li class="nav-item {{ request()->routeIs('tenant.categories.*', 'tenant.brands.*', 'tenant.warehouses.*', 'tenant.products.*', 'tenant.inventory.*', 'tenant.transfers.*') ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ request()->routeIs('tenant.categories.*', 'tenant.brands.*', 'tenant.warehouses.*', 'tenant.products.*', 'tenant.inventory.*', 'tenant.transfers.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-boxes"></i>
                        <p>
                            {{ ___('Inventory') }}
                            <i class="right fas fa-angle-left"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item">
                            <a href="{{ route('tenant.categories.index') }}" class="nav-link {{ request()->routeIs('tenant.categories.*') ? 'active' : '' }}">
                                <i class="fas fa-sitemap nav-icon"></i>
                                <p>{{ ___('Categories') }}</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('tenant.brands.index') }}" class="nav-link {{ request()->routeIs('tenant.brands.*') ? 'active' : '' }}">
                                <i class="fas fa-tags nav-icon"></i>
                                <p>{{ ___('Brands') }}</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('tenant.warehouses.index') }}" class="nav-link {{ request()->routeIs('tenant.warehouses.*') ? 'active' : '' }}">
                                <i class="fas fa-warehouse nav-icon"></i>
                                <p>{{ ___('Warehouses') }}</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('tenant.products.index') }}" class="nav-link {{ request()->routeIs('tenant.products.*') ? 'active' : '' }}">
                                <i class="fas fa-box nav-icon"></i>
                                <p>{{ ___('Products') }}</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('tenant.inventory.index') }}" class="nav-link {{ request()->routeIs('tenant.inventory.index') ? 'active' : '' }}">
                                <i class="fas fa-cubes nav-icon"></i>
                                <p>{{ ___('Stock Management') }}</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('tenant.inventory.audit') }}" class="nav-link {{ request()->routeIs('tenant.inventory.audit') ? 'active' : '' }}">
                                <i class="fas fa-clipboard-check nav-icon"></i>
                                <p>{{ ___('Stock Audit') }}</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('tenant.transfers.index') }}" class="nav-link {{ request()->routeIs('tenant.transfers.*') ? 'active' : '' }}">
                                <i class="fas fa-exchange-alt nav-icon"></i>
                                <p>{{ ___('Stock Transfers') }}</p>
                            </a>
                        </li>
                    </ul>
                <!-- Purchases Menu -->
                <li class="nav-item {{ request()->routeIs('tenant.suppliers.*') ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ request()->routeIs('tenant.suppliers.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-shopping-cart"></i>
                        <p>
                            {{ ___('Purchases') }}
                            <i class="right fas fa-angle-left"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item">
                            <a href="{{ route('tenant.purchases.index') }}" class="nav-link {{ request()->routeIs('tenant.purchases.*') ? 'active' : '' }}">
                                <i class="fas fa-file-invoice nav-icon"></i>
                                <p>{{ ___('Purchase Invoices') }}</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('tenant.suppliers.index') }}" class="nav-link {{ request()->routeIs('tenant.suppliers.*') ? 'active' : '' }}">
                                <i class="fas fa-truck nav-icon"></i>
                                <p>{{ ___('Suppliers') }}</p>
                            </a>
                        </li>
                    </ul>
                <!-- Manufacturing Module -->
                <li class="nav-item {{ request()->is('*/mrp*') ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ request()->is('*/mrp*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-industry"></i>
                        <p>
                            {{ ___('Manufacturing') }}
                            <i class="right fas fa-angle-left"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item">
                            <a href="{{ route('tenant.mrp.boms.index') }}" class="nav-link {{ request()->is('*/mrp/boms*') ? 'active' : '' }}">
                                <i class="fas fa-list-ol nav-icon"></i>
                                <p>{{ ___('Bill of Materials') }}</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('tenant.mrp.production.index') }}" class="nav-link {{ request()->is('*/mrp/production*') ? 'active' : '' }}">
                                <i class="fas fa-microchip nav-icon"></i>
                                <p>{{ ___('Production Orders') }}</p>
                            </a>
                        </li>
                    </ul>
                </li>

                <!-- CRM Module -->
                <li class="nav-item {{ request()->is('*/crm*') ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ request()->is('*/crm*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-bullseye"></i>
                        <p>
                            {{ ___('CRM') }}
                            <i class="right fas fa-angle-left"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item">
                            <a href="{{ route('tenant.crm.leads.index') }}" class="nav-link {{ request()->routeIs('tenant.crm.leads.index') ? 'active' : '' }}">
                                <i class="fas fa-id-card nav-icon"></i>
                                <p>{{ ___('Leads') }}</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('tenant.crm.pipeline') }}" class="nav-link {{ request()->routeIs('tenant.crm.pipeline') ? 'active' : '' }}">
                                <i class="fas fa-stream nav-icon"></i>
                                <p>{{ ___('Sales Pipeline') }}</p>
                            </a>
                        </li>
                    </ul>
                </li>

                <!-- Sales Menu -->
                <li class="nav-item {{ request()->routeIs('tenant.customers.*') ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ request()->routeIs('tenant.customers.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-cash-register"></i>
                        <p>
                            {{ ___('Sales') }}
                            <i class="right fas fa-angle-left"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item">
                            <a href="{{ route('tenant.sales.index') }}" class="nav-link {{ request()->routeIs('tenant.sales.*') ? 'active' : '' }}">
                                <i class="fas fa-file-invoice nav-icon"></i>
                                <p>{{ ___('Sales Invoices') }}</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('tenant.customers.index') }}" class="nav-link {{ request()->routeIs('tenant.customers.*') ? 'active' : '' }}">
                                <i class="fas fa-users nav-icon"></i>
                                <p>{{ ___('Customers') }}</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('tenant.sales-returns.index') }}" class="nav-link {{ request()->routeIs('tenant.sales-returns.*') ? 'active' : '' }}">
                                <i class="fas fa-undo nav-icon"></i>
                                <p>{{ ___('Sales Returns') }}</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('tenant.pos.index') }}" class="nav-link {{ request()->routeIs('tenant.pos.index') ? 'active' : '' }}">
                                <i class="fas fa-tv nav-icon"></i>
                                <p>{{ ___('POS (Terminal)') }}</p>
                            </a>
                        </li>
                    </ul>
                </li>

                <!-- HR Module -->
                <li class="nav-item {{ request()->is('*/hr*') ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ request()->is('*/hr*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-users-cog"></i>
                        <p>
                            {{ ___('Human Resources') }}
                            <i class="right fas fa-angle-left"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item">
                            <a href="{{ route('tenant.hr.departments.index') }}" class="nav-link {{ request()->routeIs('tenant.hr.departments.index') ? 'active' : '' }}">
                                <i class="fas fa-sitemap nav-icon"></i>
                                <p>{{ ___('Departments') }}</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('tenant.hr.employees.index') }}" class="nav-link {{ request()->routeIs('tenant.hr.employees.index') ? 'active' : '' }}">
                                <i class="fas fa-user-tie nav-icon"></i>
                                <p>{{ ___('Employees') }}</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('tenant.hr.attendance.index') }}" class="nav-link {{ request()->routeIs('tenant.hr.attendance.index') ? 'active' : '' }}">
                                <i class="fas fa-calendar-check nav-icon"></i>
                                <p>{{ ___('Attendance') }}</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('tenant.hr.payroll.index') }}" class="nav-link {{ request()->routeIs('tenant.hr.payroll.index') ? 'active' : '' }}">
                                <i class="fas fa-money-check-alt nav-icon"></i>
                                <p>{{ ___('Payroll') }}</p>
                            </a>
                        </li>
                    </ul>
                </li>

                <!-- Accounting Module -->
                <li class="nav-item {{ request()->is('*/accounting*') ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ request()->is('*/accounting*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-calculator"></i>
                        <p>
                            {{ ___('Accounting') }}
                            <i class="right fas fa-angle-left"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item">
                            <a href="{{ route('tenant.accounting.coa') }}" class="nav-link {{ request()->routeIs('tenant.accounting.coa') ? 'active' : '' }}">
                                <i class="fas fa-sitemap nav-icon"></i>
                                <p>{{ ___('Chart of Accounts') }}</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('tenant.accounting.ledger') }}" class="nav-link {{ request()->routeIs('tenant.accounting.ledger') ? 'active' : '' }}">
                                <i class="fas fa-book nav-icon"></i>
                                <p>{{ ___('General Ledger') }}</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('tenant.accounting.profit-loss') }}" class="nav-link {{ request()->routeIs('tenant.accounting.profit-loss') ? 'active' : '' }}">
                                <i class="fas fa-chart-line nav-icon"></i>
                                <p>{{ ___('Profit & Loss') }}</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('tenant.accounting.trial-balance') }}" class="nav-link {{ request()->routeIs('tenant.accounting.trial-balance') ? 'active' : '' }}">
                                <i class="fas fa-file-invoice-dollar nav-icon"></i>
                                <p>{{ ___('Trial Balance') }}</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('tenant.vouchers.index') }}" class="nav-link {{ request()->routeIs('tenant.vouchers.*') ? 'active' : '' }}">
                                <i class="fas fa-money-bill-wave nav-icon"></i>
                                <p>{{ ___('Vouchers & Payments') }}</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('tenant.transfers.index') }}" class="nav-link {{ request()->routeIs('tenant.transfers.*') ? 'active' : '' }}">
                                <i class="fas fa-exchange-alt nav-icon"></i>
                                <p>{{ ___('Internal Transfers') }}</p>
                            </a>
                        </li>
                    </ul>
                </li>

                <!-- System Settings -->
                <li class="nav-item">
                    <a href="{{ route('tenant.settings.index') }}" class="nav-link {{ request()->is('*/settings*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-cogs"></i>
                        <p>{{ ___('System Settings') }}</p>
                    </a>
                </li>
            </ul>
        </nav>
        <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
</aside>
