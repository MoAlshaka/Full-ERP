@extends('admin.layouts.master')

@section('title', ___('Tenants Management'))
@section('page_title', ___('Tenants Management'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">{{ ___('Dashboard') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Tenants') }}</li>
@endsection

@section('content')
<div class="container-fluid animate-fade-in">
    <!-- Action Bar -->
    <div class="row mb-4">
        <div class="col-12 {{ app()->getLocale() == 'ar' ? 'text-left' : 'text-right' }}">
            <button type="button" class="btn btn-modern-primary btn-lg shadow-sm px-4" data-toggle="modal" data-target="#addTenantModal">
                <i class="fas fa-plus-circle mr-2"></i> {{ ___('Add New Tenant') }}
            </button>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="card card-modern mb-4 bg-white border-0 shadow-sm">
        <div class="card-body p-3">
            <form id="filter-form" action="{{ route('admin.tenants.index') }}" method="GET">
                <div class="row align-items-end">
                    <div class="col-md-5 mb-3 mb-md-0">
                        <label class="font-weight-600 text-muted mb-2"><i class="fas fa-search {{ app()->getLocale() == 'ar' ? 'ml-1' : 'mr-1' }}"></i> {{ ___('Search for Tenant') }}</label>
                        <div class="input-group shadow-none border rounded-pill overflow-hidden bg-light">
                            <div class="input-group-prepend border-0">
                                <span class="input-group-text bg-transparent border-0"><i class="fas fa-building text-primary"></i></span>
                            </div>
                            <input type="text" name="search" class="form-control border-0 bg-transparent py-4" placeholder="{{ ___('Tenant name or domain...') }}" value="{{ request('search') }}">
                        </div>
                    </div>
                    <div class="col-md-4 mb-3 mb-md-0">
                        <label class="font-weight-600 text-muted mb-2">{{ ___('Status') }}</label>
                        <select name="status" class="form-control form-control-pill select2">
                            <option value="">{{ ___('All Status') }}</option>
                            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>{{ ___('Active') }}</option>
                            <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>{{ ___('Suspended') }}</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3 mb-md-0 d-flex">
                        <button type="submit" class="btn btn-primary flex-fill rounded-pill shadow-sm py-2">
                            <i class="fas fa-filter {{ app()->getLocale() == 'ar' ? 'ml-1' : 'mr-1' }}"></i> {{ ___('Filter') }}
                        </button>
                        <a href="{{ route('admin.tenants.index') }}" class="btn btn-outline-secondary rounded-pill shadow-sm py-2 {{ app()->getLocale() == 'ar' ? 'mr-2' : 'ml-2' }} d-flex align-items-center justify-content-center" style="width: 50px;" title="{{ ___('Reset Filters') }}">
                            <i class="fas fa-undo"></i>
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Tenants Table -->
    <div class="card card-modern shadow-lg border-0 overflow-hidden">
        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 font-weight-bold text-dark">
                <i class="fas fa-th-list mr-2 text-primary"></i> {{ ___('All Tenants') }} 
                <span class="badge badge-soft-primary ml-2 px-3">{{ $tenants->count() }}</span>
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="tenants-table">
                    <thead class="bg-light">
                        <tr>
                            <th class="py-3 px-4 text-muted small text-uppercase" style="width: 60px">#</th>
                            <th class="py-3 px-4 text-muted small text-uppercase">{{ ___('Tenant Name') }}</th>
                            <th class="py-3 px-4 text-muted small text-uppercase">{{ ___('Domain') }}</th>
                            <th class="py-3 px-4 text-muted small text-uppercase text-center">{{ ___('Plan') }}</th>
                            <th class="py-3 px-4 text-muted small text-uppercase text-center">{{ ___('Subscription') }}</th>
                            <th class="py-3 px-4 text-muted small text-uppercase text-center">{{ ___('Status') }}</th>
                            <th class="py-3 px-4 text-muted small text-uppercase">{{ ___('Created At') }}</th>
                            <th class="py-3 px-4 text-muted small text-uppercase text-right" style="width: 150px">{{ ___('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody id="tenants-tbody">
                        @forelse($tenants as $i => $tenant)
                        <tr id="tenant-row-{{ $tenant->id }}" class="transition-all hover-bg-light">
                            <td class="px-4 font-weight-bold text-muted">{{ $loop->iteration + ($tenants->currentPage() - 1) * $tenants->perPage() }}</td>
                            <td class="px-4">
                                <div class="d-flex align-items-center">
                                    <div class="avatar-sm mr-3 bg-primary-soft text-primary rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px; font-weight: 700;">
                                        {{ strtoupper(substr($tenant->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="font-weight-bold text-dark h6 mb-0">{{ $tenant->name }}</div>
                                        <small class="text-muted">{{ ___('ID:') }} {{ $tenant->id }}</small>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 text-primary font-weight-600">
                                <span class="bg-light px-2 py-1 rounded">{{ $tenant->domain }}.erp.com</span>
                            </td>
                            <td class="px-4 text-center">
                                @if($tenant->plan)
                                    <span class="badge badge-soft-primary badge-pill px-3 py-2">
                                        <i class="fas fa-gem mr-1 small"></i> {{ $tenant->plan->name }}
                                    </span>
                                    <div class="small text-muted mt-1">
                                        <i class="fas fa-clock mr-1"></i> {{ $tenant->plan->duration_in_months }} {{ ___('months') }}
                                    </div>
                                @else
                                    <span class="badge badge-secondary">{{ ___('No Plan') }}</span>
                                @endif
                            </td>
                            <td class="px-4 text-center">
                                @if($tenant->subscription_ends_at)
                                    @php $isExpired = $tenant->subscription_ends_at->isPast(); @endphp
                                    <div class="small {{ $isExpired ? 'text-danger' : 'text-success' }}">
                                        <i class="fas fa-{{ $isExpired ? 'times-circle' : 'check-circle' }} mr-1"></i>
                                        {{ $isExpired ? ___('Expired') : ___('Active') }}
                                    </div>
                                    <div class="small text-muted">
                                        {{ $tenant->subscription_starts_at?->format('Y-m-d') }} → {{ $tenant->subscription_ends_at->format('Y-m-d') }}
                                    </div>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td class="px-4 text-center">
                                <div class="d-flex justify-content-center">
                                    <div class="custom-control custom-switch custom-switch-md">
                                        <input type="checkbox" class="custom-control-input status-toggle" 
                                               id="statusSwitch{{ $tenant->id }}" 
                                               data-id="{{ $tenant->id }}"
                                               {{ $tenant->status === 'active' ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="statusSwitch{{ $tenant->id }}"></label>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 text-muted small">
                                <i class="far fa-calendar-alt mr-1"></i> {{ $tenant->created_at->format('Y-m-d') }}
                            </td>
                            <td class="px-4 text-right">
                                <div class="btn-group">
                                    <button type="button" class="btn btn-circle btn-circle-info edit-btn mr-1" 
                                            data-id="{{ $tenant->id }}"
                                            data-name="{{ $tenant->name }}"
                                            data-domain="{{ $tenant->domain }}"
                                            data-plan-id="{{ $tenant->plan_id }}"
                                            data-status="{{ $tenant->status }}"
                                            title="{{ ___('Edit') }}">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    <button type="button" class="btn btn-circle btn-sm renew-btn mr-1" 
                                            style="background:#10b981;color:white;"
                                            data-id="{{ $tenant->id }}"
                                            data-name="{{ $tenant->name }}"
                                            data-plan-id="{{ $tenant->plan_id }}"
                                            data-ends-at="{{ $tenant->subscription_ends_at?->format('Y-m-d') }}"
                                            title="{{ ___('Renew Subscription') }}">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                    <button type="button" class="btn btn-circle btn-circle-danger delete-btn" 
                                            data-id="{{ $tenant->id }}"
                                            title="{{ ___('Delete') }}">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="empty-state">
                                    <i class="fas fa-folder-open fa-4x text-light mb-3"></i>
                                    <h5 class="text-muted">{{ ___('No tenants found.') }}</h5>
                                    <p class="text-muted small">{{ ___('Start by adding your first tenant account.') }}</p>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($tenants->hasPages())
            <div class="card-footer bg-white border-top py-3 d-flex justify-content-center">
                {{ $tenants->appends(request()->query())->links('pagination::bootstrap-4') }}
            </div>
        @endif
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODALS -->
<!-- ========================================================================= -->

<!-- Add Tenant Modal (Reskinned) -->
<div class="modal fade animate-fade-in" id="addTenantModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content border-0 shadow-lg rounded-xl overflow-hidden">
            <div class="modal-header border-0 bg-primary text-white p-4">
                <h5 class="modal-title font-weight-bold mb-0">
                    <i class="fas fa-plus-circle mr-2"></i> {{ ___('Add New Tenant') }}
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="add-tenant-form" action="{{ route('admin.tenants.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4 bg-light-soft">
                    <div class="row">
                        <div class="col-md-7">
                            <h6 class="text-dark font-weight-bold mb-3"><i class="fas fa-building mr-2 text-primary"></i>{{ ___('Tenant Information') }}</h6>
                            <div class="form-group mb-3">
                                <label class="font-weight-600 mb-2">{{ ___('Tenant Name') }} <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control form-control-pill" placeholder="{{ ___('Ex: MSAR Web Solutions') }}" required>
                            </div>
                            <div class="form-group mb-4">
                                <label class="font-weight-600 mb-2">{{ ___('Domain Alias') }} <span class="text-danger">*</span></label>
                                <div class="input-group input-group-pill bg-white border overflow-hidden" style="border-radius: 25px;">
                                    <input type="text" name="domain" class="form-control border-0 bg-transparent" placeholder="{{ ___('subdomain') }}" required>
                                    <div class="input-group-append">
                                        <span class="input-group-text bg-light border-0 px-3">.erp.com</span>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label class="font-weight-600 mb-2">{{ ___('Subscription Plan') }} <span class="text-danger">*</span></label>
                                        <select name="plan_id" class="form-control form-control-pill select2" required>
                                            <option value="">-- {{ ___('Select Plan') }} --</option>
                                            @foreach($plans as $plan)
                                                <option value="{{ $plan->id }}">{{ $plan->name }} ({{ $plan->duration_in_months }} {{ ___('months') }} - ${{ number_format($plan->price, 2) }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label class="font-weight-600 mb-2">{{ ___('Initial Status') }}</label>
                                        <select name="status" class="form-control form-control-pill">
                                            <option value="active">{{ ___('Active') }}</option>
                                            <option value="suspended">{{ ___('Suspended') }}</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Side Account Info -->
                        <div class="col-md-5">
                            <div class="bg-white p-3 rounded-lg border h-100 shadow-sm">
                                <h6 class="text-primary font-weight-bold mb-3"><i class="fas fa-user-shield mr-2"></i>{{ ___('Primary Admin') }}</h6>
                                <div class="form-group mb-3">
                                    <label class="font-weight-600 small">{{ ___('Full Name') }}</label>
                                    <input type="text" name="admin_name" class="form-control form-control-pill" required>
                                </div>
                                <div class="form-group mb-3">
                                    <label class="font-weight-600 small">{{ ___('Email Address') }}</label>
                                    <input type="email" name="admin_email" class="form-control form-control-pill" placeholder="admin@domain.com" required>
                                </div>
                                <div class="form-group mb-0">
                                    <label class="font-weight-600 small">{{ ___('Default Password') }}</label>
                                    <input type="password" name="admin_password" class="form-control form-control-pill" required minlength="8">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Progress Bar -->
                    <div id="add-progress-container" class="mt-4 d-none">
                        <div class="progress progress-sm rounded-pill" style="height: 10px;">
                            <div id="add-progress-bar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" style="width: 0%"></div>
                        </div>
                        <small id="add-progress-percent" class="text-muted mt-1 d-block text-center font-weight-bold">0%</small>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 bg-white">
                    <button type="button" class="btn btn-light px-4 rounded-pill" data-dismiss="modal">{{ ___('Cancel') }}</button>
                    <button type="submit" class="btn btn-modern-primary px-5 shadow">
                        <span class="btn-text">{{ ___('Create Tenant') }}</span>
                        <span class="btn-loader d-none ml-2"><i class="fas fa-spinner fa-spin"></i></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Tenant Modal (Simple Refined) -->
<div class="modal fade" id="editTenantModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg rounded-xl">
            <div class="modal-header border-0 bg-info text-white p-4">
                <h5 class="modal-title font-weight-bold mb-0">
                    <i class="fas fa-edit mr-2"></i> {{ ___('Edit Tenant Details') }}
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="edit-tenant-form" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" id="edit-id">
                <div class="modal-body p-4">
                    <div class="form-group mb-3">
                        <label class="font-weight-600 mb-2">{{ ___('Tenant Name') }}</label>
                        <input type="text" name="name" id="edit-name" class="form-control form-control-pill" required>
                    </div>
                    <div class="form-group mb-4">
                        <label class="font-weight-600 mb-2">{{ ___('Domain Alias') }}</label>
                        <input type="text" name="domain" id="edit-domain" class="form-control form-control-pill" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label class="font-weight-600 mb-2">{{ ___('Plan Type') }}</label>
                                <select name="plan_id" id="edit-plan" class="form-control form-control-pill select2">
                                    <option value="">-- {{ ___('Select Plan') }} --</option>
                                    @foreach($plans as $plan)
                                        <option value="{{ $plan->id }}">{{ $plan->name }} ({{ $plan->duration_in_months }} {{ ___('months') }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label class="font-weight-600 mb-2">{{ ___('Status') }}</label>
                                <select name="status" id="edit-status" class="form-control form-control-pill">
                                    <option value="active">{{ ___('Active') }}</option>
                                    <option value="suspended">{{ ___('Suspended') }}</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4">
                    <button type="button" class="btn btn-light px-4 rounded-pill" data-dismiss="modal">{{ ___('Cancel') }}</button>
                    <button type="submit" class="btn btn-info px-5 rounded-pill text-white shadow">
                        <span class="btn-text">{{ ___('Update Tenant') }}</span>
                        <span class="btn-loader d-none ml-2"><i class="fas fa-spinner fa-spin"></i></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


<!-- ============================================================ -->
<!-- Renew Subscription Modal -->
<!-- ============================================================ -->
<div class="modal fade" id="renewModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius:1.25rem;overflow:hidden;">
            <div class="modal-header border-0 p-4 text-white" style="background:linear-gradient(135deg,#10b981,#059669);">
                <h5 class="modal-title font-weight-bold mb-0">
                    <i class="fas fa-sync-alt mr-2"></i> {{ ___('Renew Subscription') }}
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4">
                <!-- Tenant Info Banner -->
                <div class="alert border-0 mb-4" style="background:#ecfdf5;border-left:4px solid #10b981 !important;border-radius:12px;">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-building text-success mr-3 fa-lg"></i>
                        <div>
                            <div class="font-weight-bold text-dark" id="renew-tenant-name"></div>
                            <small class="text-muted">{{ ___('Current subscription ends') }}: <strong id="renew-current-end"></strong></small>
                        </div>
                    </div>
                </div>

                <!-- Plan Selection -->
                <div class="form-group mb-3">
                    <label class="font-weight-600">{{ ___('Select Renewal Plan') }} <span class="text-danger">*</span></label>
                    <select id="renew-plan-id" class="form-control form-control-pill" required>
                        <option value="">-- {{ ___('Choose a plan') }} --</option>
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}"
                                    data-duration="{{ $plan->duration_in_months }}"
                                    data-price="{{ $plan->price }}">
                                {{ $plan->name }} &mdash; {{ $plan->duration_in_months }} {{ ___('months') }} / ${{ number_format($plan->price, 2) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Auto-calculated new end date preview -->
                <div id="renew-preview" class="d-none p-3 mt-2" style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:12px;">
                    <div class="text-center">
                        <div class="text-muted small mb-1">{{ ___('New subscription period') }}:</div>
                        <div class="font-weight-bold text-success h6" id="renew-preview-dates"></div>
                        <span class="badge badge-pill mt-1 px-3 py-2 text-white" style="background:#10b981;" id="renew-preview-duration"></span>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 p-4 bg-white">
                <button type="button" class="btn btn-light px-4 rounded-pill" data-dismiss="modal">{{ ___('Cancel') }}</button>
                <button type="button" id="renew-submit-btn" class="btn px-5 rounded-pill shadow text-white font-weight-bold" style="background:#10b981;" disabled>
                    <span class="btn-text"><i class="fas fa-sync-alt mr-1"></i> {{ ___('Confirm Renewal') }}</span>
                    <span class="btn-loader d-none ml-2"><i class="fas fa-spinner fa-spin"></i></span>
                </button>
            </div>
        </div>
    </div>
</div>

@endsection


@push('styles')
<style>
    .bg-primary-soft { background-color: rgba(99, 102, 241, 0.1); }
    .bg-light-soft { background-color: #fcfdfe; }
    .text-primary { color: #6366f1 !important; }
    .badge-soft-info { background-color: #e0f2fe; color: #0369a1; }
    .badge-soft-success { background-color: #dcfce7; color: #15803d; }
    .badge-soft-purple { background-color: #f3e8ff; color: #7e22ce; }
    .badge-soft-primary { background-color: #e0e7ff; color: #4338ca; }
    .font-weight-600 { font-weight: 600; }
    .rounded-xl { border-radius: 1.25rem !important; }
    .hover-bg-light:hover { background-color: #f8fafc; }
    .transition-all { transition: all 0.3s ease; }



    [dir="rtl"] .modal-header .close { margin: 0; order: -1; }
    [dir="rtl"] .modal-header .modal-title { margin: 0; text-align: right; flex: 1; }
    [dir="rtl"] .input-group-pill .form-control { border-radius: 0 !important; }
    [dir="rtl"] .input-group-pill .input-group-append span { border-radius: 25px 0 0 25px !important; }
    [dir="rtl"] .input-group-pill .input-group-prepend span { border-radius: 0 25px 25px 0 !important; }
</style>
@endpush

@push('scripts')
<script>
    $(document).ready(function() {
        const csrfToken = "{{ csrf_token() }}";

        // Global Toastr Config
        toastr.options = {
            "positionClass": "toast-top-left",
            "rtl": {{ app()->getLocale() == 'ar' ? 'true' : 'false' }},
            "timeOut": 3000,
            "progressBar": true
        };

        // Select2 Initializer
        $('.select2').select2({
            theme: 'bootstrap4',
            width: '100%'
        });

        // --------- AJAX CRUD ---------

        // Add Tenant AJAX
        $('#add-tenant-form').on('submit', function(e) {
            e.preventDefault();
            let form = $(this);
            let btn = form.find('button[type="submit"]');
            let formData = new FormData(this);
            let progressBar = $('#add-progress-bar');
            let progressContainer = $('#add-progress-container');
            let progressPercent = $('#add-progress-percent');

            btn.prop('disabled', true);
            btn.find('.btn-text').addClass('d-none');
            btn.find('.btn-loader').removeClass('d-none');

            $.ajax({
                url: form.attr('action'),
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                xhr: function() {
                    let xhr = new window.XMLHttpRequest();
                    xhr.upload.addEventListener("progress", function(evt) {
                        if (evt.lengthComputable) {
                            let percentComplete = Math.round((evt.loaded / evt.total) * 100);
                            progressContainer.removeClass('d-none');
                            progressBar.width(percentComplete + '%');
                            progressBar.html(percentComplete + '%');
                            progressPercent.html(percentComplete + '%');
                        }
                    }, false);
                    return xhr;
                },
                success: function(response) {
                    if (response.status === 200) {
                        toastr.success(response.message);
                        $('#addTenantModal').modal('hide');
                        setTimeout(() => { location.reload(); }, 1200);
                    }
                },
                error: function(xhr) {
                    progressContainer.addClass('d-none');
                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;
                        $.each(errors, function(key, value) {
                            toastr.error(value[0]);
                        });
                    } else if(xhr.status === 500) {
                        toastr.error(xhr.responseJSON.message);
                    } else {
                        toastr.error("{{ ___('Something went wrong') }}");
                    }
                },
                complete: function() {
                    btn.prop('disabled', false);
                    btn.find('.btn-text').removeClass('d-none');
                    btn.find('.btn-loader').addClass('d-none');
                }
            });
        });

        // Edit Button Click
        $(document).on('click', '.edit-btn', function() {
            let id = $(this).data('id');
            let name = $(this).data('name');
            let domain = $(this).data('domain');
            let planId = $(this).data('plan-id');

            $('#edit-id').val(id);
            $('#edit-name').val(name);
            $('#edit-domain').val(domain);
            $('#edit-plan').val(planId).trigger('change');
            $('#edit-status').val(status);
            
            $('#edit-tenant-form').attr('action', "{{ url('admin/tenants') }}/" + id);
            $('#editTenantModal').modal('show');
        });

        // Update Tenant AJAX
        $('#edit-tenant-form').on('submit', function(e) {
            e.preventDefault();
            let form = $(this);
            let btn = form.find('button[type="submit"]');
            let formData = new FormData(this);

            btn.prop('disabled', true);
            btn.find('.btn-text').addClass('d-none');
            btn.find('.btn-loader').removeClass('d-none');

            $.ajax({
                url: form.attr('action'),
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.status === 200) {
                        toastr.success(response.message);
                        $('#editTenantModal').modal('hide');
                        setTimeout(() => { location.reload(); }, 1200);
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;
                        $.each(errors, function(key, value) {
                            toastr.error(value[0]);
                        });
                    } else {
                        toastr.error("{{ ___('Something went wrong') }}");
                    }
                },
                complete: function() {
                    btn.prop('disabled', false);
                    btn.find('.btn-text').removeClass('d-none');
                    btn.find('.btn-loader').addClass('d-none');
                }
            });
        });

        // Toggle Status AJAX
        $(document).on('change', '.status-toggle', function() {
            let id = $(this).data('id');
            let checkbox = $(this);
            
            $.ajax({
                url: "{{ url('admin/tenants') }}/" + id + "/toggle-status",
                method: 'POST',
                data: { _token: csrfToken },
                success: function(response) {
                    toastr.success(response.message);
                },
                error: function() {
                    toastr.error("{{ ___('Failed to update status') }}");
                    checkbox.prop('checked', !checkbox.prop('checked')); // Revert
                }
            });
        });

        // Delete AJAX
        $(document).on('click', '.delete-btn', function() {
            let id = $(this).data('id');
            Swal.fire({
                title: "{{ ___('Are you sure?') }}",
                text: "{{ ___('This will delete the tenant and all associated data permanently!') }}",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ff2d55',
                cancelButtonColor: '#8e8e93',
                confirmButtonText: "{{ ___('Yes, Delete Permanently') }}",
                cancelButtonText: "{{ ___('Cancel') }}",
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ url('admin/tenants') }}/" + id,
                        method: 'POST',
                        data: {
                            _token: csrfToken,
                            _method: "DELETE"
                        },
                        success: function(response) {
                            if (response.status === 200) {
                                toastr.success(response.message);
                                $('#tenant-row-' + id).fadeOut(400, function() {
                                    $(this).remove();
                                });
                            }
                        },
                        error: function(xhr) {
                            toastr.error("{{ ___('Failed to delete tenant') }}");
                        }
                    });
                }
            });
        });
        // ---- RENEW SUBSCRIPTION ----
        let renewTenantId = null;
        let renewCurrentEndsAt = null;

        $(document).on('click', '.renew-btn', function() {
            renewTenantId   = $(this).data('id');
            renewCurrentEndsAt = $(this).data('ends-at');
            let name        = $(this).data('name');

            $('#renew-tenant-name').text(name);
            $('#renew-current-end').text(renewCurrentEndsAt || '{{ ___('No active subscription') }}');
            $('#renew-plan-id').val('').trigger('change');
            $('#renew-preview').addClass('d-none');
            $('#renew-submit-btn').prop('disabled', true);
            $('#renewModal').modal('show');
        });

        // Preview new dates when plan is selected
        $('#renew-plan-id').on('change', function() {
            let duration = parseInt($(this).find(':selected').data('duration'));
            if (!duration) {
                $('#renew-preview').addClass('d-none');
                $('#renew-submit-btn').prop('disabled', true);
                return;
            }

            // Smart start: if still active, extend from end; else start today
            let now = new Date();
            let currentEnd = renewCurrentEndsAt ? new Date(renewCurrentEndsAt) : null;
            let startDate = (currentEnd && currentEnd > now) ? currentEnd : now;
            let endDate = new Date(startDate);
            endDate.setMonth(endDate.getMonth() + duration);

            let fmt = d => d.toISOString().split('T')[0];
            $('#renew-preview-dates').text(fmt(startDate) + '  →  ' + fmt(endDate));
            $('#renew-preview-duration').text(duration + ' {{ ___('months') }}');
            $('#renew-preview').removeClass('d-none');
            $('#renew-submit-btn').prop('disabled', false);
        });

        // Submit renewal
        $('#renew-submit-btn').on('click', function() {
            let btn = $(this);
            let planId = $('#renew-plan-id').val();
            if (!planId || !renewTenantId) return;

            btn.prop('disabled', true);
            btn.find('.btn-text').addClass('d-none');
            btn.find('.btn-loader').removeClass('d-none');

            $.ajax({
                url: "{{ url('admin/tenants') }}/" + renewTenantId + "/renew",
                method: 'POST',
                data: { _token: csrfToken, plan_id: planId },
                success: function(res) {
                    if (res.status === 200) {
                        toastr.success(res.message);
                        $('#renewModal').modal('hide');
                        setTimeout(() => location.reload(), 1500);
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        $.each(xhr.responseJSON.errors, function(k,v){ toastr.error(v[0]); });
                    } else {
                        toastr.error("{{ ___('Failed to renew subscription') }}");
                    }
                },
                complete: function() {
                    btn.prop('disabled', false);
                    btn.find('.btn-text').removeClass('d-none');
                    btn.find('.btn-loader').addClass('d-none');
                }
            });
        });

        // Init select2 inside renewal modal
        $('#renewModal').on('shown.bs.modal', function() {
            if (!$('.select2-renew').hasClass('select2-hidden-accessible')) {
                $('.select2-renew').select2({ theme: 'bootstrap4', width: '100%', dropdownParent: $('#renewModal') });
                // Re-bind change after select2 init
                $('.select2-renew').on('change', function() {
                    $('#renew-plan-id').trigger('change');
                });
            }
        });

        });
</script>
@endpush
