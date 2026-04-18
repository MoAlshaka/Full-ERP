@include('tenant.layouts.header')

<body
    class="hold-transition sidebar-mini layout-fixed layout-navbar-fixed layout-footer-fixed {{ app()->getLocale() == 'ar' ? 'rtl' : '' }}">
    <div class="wrapper">

        @include('tenant.layouts.navbar')

        @include('tenant.layouts.sidebar')

        <!-- Content Wrapper. Contains page content -->
        <div class="content-wrapper">
            <!-- Content Header (Page header) -->
            <div class="content-header">
                <div class="container-fluid">
                    <div class="row mb-2">
                        <div class="col-sm-6">
                            <h1 class="m-0 text-dark">@yield('page_title', ___('Dashboard'))</h1>
                        </div><!-- /.col -->
                        <div
                            class="col-sm-6 d-flex {{ app()->getLocale() == 'ar' ? 'justify-content-start' : 'justify-content-end' }}">
                            <ol class="breadcrumb bg-transparent p-0 m-0">
                                <li class="breadcrumb-item"><a
                                        href="{{ route('tenant.dashboard') }}">{{ ___('Home') }}</a></li>
                                @yield('breadcrumb')
                            </ol>
                        </div><!-- /.col -->
                    </div><!-- /.row -->
                </div><!-- /.container-fluid -->
            </div>
            <!-- /.content-header -->

            <!-- Main content -->
            <section class="content">
                <div class="container-fluid">
                    @yield('content')
                </div><!--/. container-fluid -->
            </section>
            <!-- /.content -->
        </div>
        <!-- /.content-wrapper -->

        <!-- Control Sidebar -->
        <aside class="control-sidebar control-sidebar-dark">
            <!-- Control sidebar content goes here -->
        </aside>
        <!-- /.control-sidebar -->

        @include('tenant.layouts.footer')
