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
        
        <!-- Low Stock Alerts Notification -->
        <li class="nav-item dropdown">
            <a class="nav-link" data-toggle="dropdown" href="#" title="{{ ___('Low Stock Alerts') }}">
                <i class="fas fa-exclamation-triangle text-warning"></i>
                @if(isset($navLowStockCount) && $navLowStockCount > 0)
                    <span class="badge badge-danger navbar-badge">{{ $navLowStockCount }}</span>
                @endif
            </a>
            <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right shadow-lg border-0" style="border-radius: 12px;">
                <span class="dropdown-item dropdown-header font-weight-bold">{{ isset($navLowStockCount) ? $navLowStockCount : 0 }} {{ ___('Low Stock Alerts') }}</span>
                <div class="dropdown-divider"></div>
                <a href="{{ route('tenant.products.index') }}" class="dropdown-item text-center small text-primary py-3">
                    <i class="fas fa-eye mr-2"></i> {{ ___('View All Products') }}
                </a>
            </div>
        </li>

        <!-- General Notifications -->
        <li class="nav-item dropdown">
            <a class="nav-link" data-toggle="dropdown" href="#" title="{{ ___('Notifications') }}">
                <i class="far fa-bell"></i>
                @if(isset($unreadNotificationsCount) && $unreadNotificationsCount > 0)
                    <span class="badge badge-warning navbar-badge notifications-badge">{{ $unreadNotificationsCount }}</span>
                @endif
            </a>
            <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right shadow-lg border-0" style="border-radius: 12px; width: 350px;">
                <div class="dropdown-header d-flex justify-content-between align-items-center py-3">
                    <span class="font-weight-bold text-dark">{{ isset($unreadNotificationsCount) ? $unreadNotificationsCount : 0 }} {{ ___('Notifications') }}</span>
                    @if(isset($unreadNotificationsCount) && $unreadNotificationsCount > 0)
                        <button onclick="markAllAsRead()" class="btn btn-xs btn-link text-primary p-0">{{ ___('Mark all as read') }}</button>
                    @endif
                </div>
                <div class="dropdown-divider m-0"></div>
                <div class="notification-items" style="max-height: 400px; overflow-y: auto;">
                    @if(isset($recentNotifications) && $recentNotifications->count() > 0)
                        @foreach($recentNotifications as $notification)
                            <div class="dropdown-item py-3 border-bottom position-relative notification-item {{ is_null($notification->read_at) ? 'unread-notification' : '' }}" 
                                 id="notification-{{ $notification->id }}"
                                 style="{{ is_null($notification->read_at) ? 'background-color: #f0f7ff;' : 'background-color: #ffffff;' }}">
                                <div class="media">
                                    <div class="media-body mr-2">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <h3 class="dropdown-item-title font-weight-bold mb-0" style="font-size: 14px; line-height: 1.2;">
                                                <a href="{{ $notification->data['action_url'] ?? '#' }}" class="text-dark">{{ $notification->data['title'] }}</a>
                                            </h3>
                                            <span class="text-xs text-muted text-nowrap ml-2"><i class="fas fa-clock"></i> {{ $notification->created_at->diffForHumans() }}</span>
                                        </div>
                                        <p class="text-sm text-muted mt-1 mb-0">{{ Str::limit($notification->data['message'], 60) }}</p>
                                    </div>
                                    <div class="notification-actions ml-2 d-flex flex-column align-items-center">
                                        @if(is_null($notification->read_at))
                                            <button onclick="markAsRead(event, '{{ $notification->id }}')" class="btn btn-link btn-xs p-0 text-primary mb-2" title="{{ ___('Mark as read') }}">
                                                <i class="fas fa-circle" style="font-size: 8px;"></i>
                                            </button>
                                        @endif
                                        <button onclick="deleteNotification(event, '{{ $notification->id }}')" class="btn btn-link btn-xs p-0 text-danger" title="{{ ___('Delete') }}">
                                            <i class="fas fa-times" style="font-size: 12px;"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="dropdown-item text-center py-4 text-muted">
                            <i class="fas fa-bell-slash mb-2 d-block" style="font-size: 24px; opacity: 0.5;"></i>
                            {{ ___('No new notifications') }}
                        </div>
                    @endif
                </div>
                <div class="dropdown-divider m-0"></div>
                <a href="#" class="dropdown-item text-center small text-primary py-3 font-weight-bold">
                    {{ ___('View All Notifications') }}
                </a>
            </div>
        </li>

        <script>
            function updateNotificationBadge(delta) {
                const badges = document.querySelectorAll('.notifications-badge');
                const headerCount = document.querySelector('.dropdown-header .text-dark');
                
                badges.forEach(badge => {
                    let currentCount = parseInt(badge.innerText) || 0;
                    let count = currentCount + delta;
                    if (count <= 0) {
                        badge.style.display = 'none';
                        badge.innerText = '0';
                    } else {
                        badge.style.display = 'block';
                        badge.innerText = count;
                    }
                });

                if (headerCount) {
                    let currentCount = parseInt(headerCount.innerText) || 0;
                    let count = currentCount + delta;
                    headerCount.innerText = (count > 0 ? count : 0) + ' {{ ___("Notifications") }}';
                }
            }

            function markAsRead(event, id) {
                if(event) event.stopPropagation();
                
                fetch(`{{ url(app()->getLocale().'/tenant/notifications') }}/${id}/mark-as-read`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Content-Type': 'application/json'
                    }
                }).then(response => response.json())
                  .then(data => {
                      if(data.success) {
                          const item = document.getElementById(`notification-${id}`);
                          if(item) {
                              item.style.backgroundColor = '#ffffff';
                              item.classList.remove('unread-notification');
                              const circle = item.querySelector('.fa-circle');
                              if(circle) circle.parentElement.remove();
                              updateNotificationBadge(-1);
                          }
                      }
                  });
            }

            function deleteNotification(event, id) {
                if(event) event.stopPropagation();
                if(!confirm('{{ ___("Are you sure you want to delete this notification?") }}')) return;

                const item = document.getElementById(`notification-${id}`);
                const isUnread = item ? item.classList.contains('unread-notification') : false;

                fetch(`{{ url(app()->getLocale().'/tenant/notifications') }}/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Content-Type': 'application/json'
                    }
                }).then(response => response.json())
                  .then(data => {
                      if(data.success) {
                          if(item) {
                              item.remove();
                              if(isUnread) updateNotificationBadge(-1);
                          }
                          
                          // If no items left, show "No new notifications"
                          const container = document.querySelector('.notification-items');
                          if(container && container.children.length === 0) {
                              container.innerHTML = `<div class="dropdown-item text-center py-4 text-muted">
                                  <i class="fas fa-bell-slash mb-2 d-block" style="font-size: 24px; opacity: 0.5;"></i>
                                  {{ ___('No new notifications') }}
                              </div>`;
                          }
                      }
                  });
            }

            function markAllAsRead(event) {
                if(event) event.stopPropagation();
                
                fetch(`{{ route('tenant.notifications.mark-all-as-read') }}`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Content-Type': 'application/json'
                    }
                }).then(response => response.json())
                  .then(data => {
                      if(data.success) {
                          const unreadItems = document.querySelectorAll('.unread-notification');
                          unreadItems.forEach(item => {
                              item.style.backgroundColor = '#ffffff';
                              item.classList.remove('unread-notification');
                              const circle = item.querySelector('.fa-circle');
                              if(circle) circle.parentElement.remove();
                          });
                          
                          const badges = document.querySelectorAll('.navbar-badge');
                          badges.forEach(badge => {
                              badge.style.display = 'none';
                              badge.innerText = '0';
                          });
                          
                          const headerCount = document.querySelector('.dropdown-header .text-dark');
                          if(headerCount) headerCount.innerText = '0 {{ ___("Notifications") }}';
                          
                          const markAllBtn = document.querySelector('button[onclick^="markAllAsRead"]');
                          if(markAllBtn) markAllBtn.remove();
                      }
                  });
            }
        </script>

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
