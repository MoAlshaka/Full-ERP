<!-- Main Sidebar Container -->
<aside class="main-sidebar sidebar-dark-primary sidebar-modern">
    <!-- Brand Logo -->
    <a href="{{ route('admin.dashboard') }}" class="brand-link border-bottom-0">
        <img src="{{ asset('assets/dist/img/AdminLTELogo.png') }}" alt="ERP Logo" class="brand-image img-circle"
            style="opacity: .9">
        <span class="brand-text font-weight-bold ml-2">ERP Admin</span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar">
        <!-- Sidebar user panel (optional) -->
        <div class="user-panel mt-3 pb-3 mb-3 d-flex">
            <div class="image">
                <img src="{{ asset('assets/dist/img/user2-160x160.jpg') }}" class="img-circle elevation-2" alt="User Image">
            </div>
            <div class="info">
                <a href="#" class="d-block">{{ auth('admin')->user()->name }}</a>
            </div>
        </div>

        <!-- Sidebar Menu -->
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu"
                data-accordion="false">
                
                <!-- System Admin Menu -->
                <li class="nav-item">
                    <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-tachometer-alt"></i>
                        <p>{{ ___('Dashboard') }}</p>
                    </a>
                </li>

                <li class="nav-item text-muted px-3 mt-3 mb-1 small text-uppercase font-weight-bold">
                    {{ ___('Core Management') }}
                </li>

                <li class="nav-item">
                    <a href="{{ route('admin.tenants.index') }}" class="nav-link {{ request()->routeIs('admin.tenants.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-building"></i>
                        <p>{{ ___('Tenants') }}</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('admin.plans.index') }}" class="nav-link {{ request()->routeIs('admin.plans.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-tags"></i>
                        <p>{{ ___('Subscription Plans') }}</p>
                    </a>
                </li>
                
            </ul>
        </nav>
        <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
</aside>
