<!-- Navbar -->
<nav class="main-header navbar navbar-expand navbar-white navbar-light navbar-modern border-bottom-0">
    <!-- Hamburger + Home -->
    <ul class="navbar-nav">
        <li class="nav-item">
            <a class="nav-link" data-widget="pushmenu" href="#"><i class="fas fa-bars"></i></a>
        </li>
        <li class="nav-item d-none d-sm-inline-block">
            <a href="{{ route('tenant.dashboard') }}" class="nav-link">{{ ___('Home') }}</a>
        </li>
    </ul>

    <!-- Search Form -->
    <form class="form-inline {{ app()->getLocale() == 'ar' ? 'mr-3' : 'ml-3' }}">
        <div class="input-group input-group-sm">
            <input class="form-control form-control-navbar" type="search"
                placeholder="{{ ___('Search') }}" aria-label="Search">
            <div class="input-group-append">
                <button class="btn btn-navbar" type="submit">
                    <i class="fas fa-search"></i>
                </button>
            </div>
        </div>
    </form>

    <!-- User items — mr-auto (RTL) pushes LEFT, ml-auto (LTR) pushes RIGHT -->
    <ul class="navbar-nav {{ app()->getLocale() == 'ar' ? 'mr-auto' : 'ml-auto' }}">
        <!-- Language -->
        <li class="nav-item dropdown">
            <a class="nav-link" data-toggle="dropdown" href="#">
                <i class="fas fa-globe mr-1"></i>
                {{ strtoupper(app()->getLocale()) }}
            </a>
            <div class="dropdown-menu dropdown-menu-right p-0">
                @foreach (LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
                    <a rel="alternate" hreflang="{{ $localeCode }}"
                        href="{{ LaravelLocalization::getLocalizedURL($localeCode, null, [], true) }}"
                        class="dropdown-item {{ app()->getLocale() == $localeCode ? 'active bg-primary' : '' }} py-2">
                        {{ $properties['native'] }}
                    </a>
                @endforeach
            </div>
        </li>

        <!-- User -->
        <li class="nav-item dropdown">
            <a class="nav-link" data-toggle="dropdown" href="#">
                @if(auth()->user()->avatar_url)
                    <img src="{{ auth()->user()->avatar_url }}" class="rounded-circle mr-1 shadow-sm" style="width: 30px; height: 30px; object-fit: cover; border: 2px solid #fff;">
                @else
                    <i class="fas fa-user-circle mr-1"></i>
                @endif
                {{ auth()->user()->name ?? 'User' }}
                <i class="fas fa-caret-down ml-1"></i>
            </a>
            <div class="dropdown-menu dropdown-menu-right">
                <a href="{{ route('tenant.profile.index') }}" class="dropdown-item"><i class="fas fa-user mr-2"></i> Profile</a>
                <div class="dropdown-divider"></div>
                <form method="POST" action="{{ route('tenant.logout') }}">
                    @csrf
                    <button type="submit" class="dropdown-item">
                        <i class="fas fa-sign-out-alt mr-2"></i> Logout
                    </button>
                </form>
            </div>
        </li>
    </ul>
</nav>
<!-- /.navbar -->
