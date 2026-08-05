@extends('admin.layouts.master')

@section('title', ___('Subscription Plans'))
@section('page_title', ___('Subscription Plans'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">{{ ___('Dashboard') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Subscription Plans') }}</li>
@endsection

@section('content')
<div class="container-fluid animate-fade-in">

    <!-- Action Bar -->
    <div class="row mb-4">
        <div class="col-12 text-right">
            <button type="button" class="btn btn-modern-primary btn-lg shadow-sm px-4" data-toggle="modal" data-target="#addPlanModal">
                <i class="fas fa-plus-circle mr-2"></i> {{ ___('Add New Plan') }}
            </button>
        </div>
    </div>

    <!-- Plans Grid -->
    <div class="row" id="plans-container">
        @forelse($plans as $plan)
        <div class="col-md-4 mb-4" id="plan-card-{{ $plan->id }}">
            <div class="card card-modern border-0 shadow h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h5 class="font-weight-bold text-dark mb-1">{{ $plan->name }}</h5>
                            <span class="badge {{ $plan->status ? 'badge-soft-success' : 'badge-soft-danger' }} px-2 py-1">
                                <i class="fas fa-{{ $plan->status ? 'check-circle' : 'times-circle' }} mr-1"></i>
                                {{ $plan->status ? ___('Active') : ___('Inactive') }}
                            </span>
                        </div>
                        <div class="text-right">
                            <div class="h3 font-weight-bold text-primary mb-0">${{ number_format($plan->price, 2) }}</div>
                            <small class="text-muted">{{ ___('per subscription') }}</small>
                        </div>
                    </div>

                    <hr>

                    <div class="d-flex align-items-center mb-3">
                        <div class="icon-box bg-primary-soft rounded-circle d-flex align-items-center justify-content-center mr-3" style="width:40px;height:40px;">
                            <i class="fas fa-calendar-alt text-primary"></i>
                        </div>
                        <div>
                            <div class="font-weight-bold text-dark">{{ $plan->duration_in_months }} {{ ___('Months') }}</div>
                            <small class="text-muted">{{ ___('Subscription Duration') }}</small>
                        </div>
                    </div>

                    <div class="d-flex align-items-center mb-4">
                        <div class="icon-box bg-success-soft rounded-circle d-flex align-items-center justify-content-center mr-3" style="width:40px;height:40px;">
                            <i class="fas fa-building text-success"></i>
                        </div>
                        <div>
                            <div class="font-weight-bold text-dark">{{ $plan->tenants_count ?? 0 }} {{ ___('Tenants') }}</div>
                            <small class="text-muted">{{ ___('Currently Subscribed') }}</small>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center">
                        <!-- Toggle Status -->
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input plan-status-toggle"
                                   id="planStatus{{ $plan->id }}"
                                   data-id="{{ $plan->id }}"
                                   {{ $plan->status ? 'checked' : '' }}>
                            <label class="custom-control-label small text-muted" for="planStatus{{ $plan->id }}">{{ ___('Active') }}</label>
                        </div>
                        <div>
                            <button class="btn btn-circle btn-circle-info btn-sm edit-plan-btn mr-1"
                                    data-id="{{ $plan->id }}"
                                    data-name="{{ $plan->name }}"
                                    data-price="{{ $plan->price }}"
                                    data-duration="{{ $plan->duration_in_months }}"
                                    data-status="{{ $plan->status ? 1 : 0 }}"
                                    title="{{ ___('Edit') }}">
                                <i class="fas fa-pen"></i>
                            </button>
                            <button class="btn btn-circle btn-circle-danger btn-sm delete-plan-btn"
                                    data-id="{{ $plan->id }}"
                                    data-name="{{ $plan->name }}"
                                    title="{{ ___('Delete') }}">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="col-12">
            <div class="card card-modern border-0 shadow text-center py-5">
                <div class="card-body">
                    <i class="fas fa-tags fa-4x text-light mb-3"></i>
                    <h5 class="text-muted">{{ ___('No subscription plans yet.') }}</h5>
                    <p class="text-muted small">{{ ___('Click "Add New Plan" to create your first subscription plan.') }}</p>
                </div>
            </div>
        </div>
        @endforelse
    </div>
</div>

<!-- ============================================================ -->
<!-- MODALS -->
<!-- ============================================================ -->

<!-- Add Plan Modal -->
<div class="modal fade" id="addPlanModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg rounded-xl overflow-hidden">
            <div class="modal-header border-0 bg-primary text-white p-4">
                <h5 class="modal-title font-weight-bold mb-0">
                    <i class="fas fa-plus-circle mr-2"></i> {{ ___('Add New Plan') }}
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="add-plan-form" action="{{ route('admin.plans.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="form-group mb-3">
                        <label class="font-weight-600">{{ ___('Plan Name') }} <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-pill" placeholder="{{ ___('e.g. Gold Plan, Pro Monthly') }}" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label class="font-weight-600">{{ ___('Price ($)') }} <span class="text-danger">*</span></label>
                                <div class="input-group" style="border-radius: 25px; overflow: hidden; border: 1px solid #dee2e6;">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text border-0 bg-light">$</span>
                                    </div>
                                    <input type="number" name="price" step="0.01" min="0" class="form-control border-0" placeholder="0.00" required>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label class="font-weight-600">{{ ___('Duration (Months)') }} <span class="text-danger">*</span></label>
                                <div class="input-group" style="border-radius: 25px; overflow: hidden; border: 1px solid #dee2e6;">
                                    <input type="number" name="duration_in_months" min="1" class="form-control border-0" placeholder="12" required>
                                    <div class="input-group-append">
                                        <span class="input-group-text border-0 bg-light">{{ ___('months') }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="add-status" name="status" value="1" checked>
                            <label class="custom-control-label font-weight-600" for="add-status">{{ ___('Active (available for new tenants)') }}</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 bg-white">
                    <button type="button" class="btn btn-light px-4 rounded-pill" data-dismiss="modal">{{ ___('Cancel') }}</button>
                    <button type="submit" class="btn btn-modern-primary px-5 shadow">
                        <span class="btn-text">{{ ___('Create Plan') }}</span>
                        <span class="btn-loader d-none ml-2"><i class="fas fa-spinner fa-spin"></i></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Plan Modal -->
<div class="modal fade" id="editPlanModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg rounded-xl overflow-hidden">
            <div class="modal-header border-0 bg-info text-white p-4">
                <h5 class="modal-title font-weight-bold mb-0">
                    <i class="fas fa-edit mr-2"></i> {{ ___('Edit Plan') }}
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="edit-plan-form" method="POST">
                @csrf @method('PUT')
                <input type="hidden" id="edit-plan-id">
                <div class="modal-body p-4">
                    <div class="form-group mb-3">
                        <label class="font-weight-600">{{ ___('Plan Name') }} <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="edit-plan-name" class="form-control form-control-pill" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label class="font-weight-600">{{ ___('Price ($)') }}</label>
                                <div class="input-group" style="border-radius: 25px; overflow: hidden; border: 1px solid #dee2e6;">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text border-0 bg-light">$</span>
                                    </div>
                                    <input type="number" name="price" id="edit-plan-price" step="0.01" min="0" class="form-control border-0" required>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label class="font-weight-600">{{ ___('Duration (Months)') }}</label>
                                <div class="input-group" style="border-radius: 25px; overflow: hidden; border: 1px solid #dee2e6;">
                                    <input type="number" name="duration_in_months" id="edit-plan-duration" min="1" class="form-control border-0" required>
                                    <div class="input-group-append">
                                        <span class="input-group-text border-0 bg-light">{{ ___('months') }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="edit-plan-status" name="status" value="1">
                            <label class="custom-control-label font-weight-600" for="edit-plan-status">{{ ___('Active') }}</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 bg-white">
                    <button type="button" class="btn btn-light px-4 rounded-pill" data-dismiss="modal">{{ ___('Cancel') }}</button>
                    <button type="submit" class="btn btn-info text-white px-5 rounded-pill shadow">
                        <span class="btn-text">{{ ___('Update Plan') }}</span>
                        <span class="btn-loader d-none ml-2"><i class="fas fa-spinner fa-spin"></i></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .bg-primary-soft { background-color: rgba(99, 102, 241, 0.1); }
    .bg-success-soft { background-color: rgba(16, 185, 129, 0.1); }
    .badge-soft-success { background-color: #dcfce7; color: #15803d; }
    .badge-soft-danger  { background-color: #fee2e2; color: #b91c1c; }
    .rounded-xl { border-radius: 1.25rem !important; }
    .font-weight-600 { font-weight: 600; }
    .card-modern { transition: transform 0.2s ease, box-shadow 0.2s ease; }
    .card-modern:hover { transform: translateY(-4px); box-shadow: 0 12px 40px rgba(0,0,0,0.12) !important; }
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    const csrfToken = "{{ csrf_token() }}";

    toastr.options = {
        "positionClass": "toast-top-left",
        "rtl": {{ app()->getLocale() == 'ar' ? 'true' : 'false' }},
        "timeOut": 3000,
        "progressBar": true
    };

    // ---- ADD PLAN ----
    $('#add-plan-form').on('submit', function(e) {
        e.preventDefault();
        let form = $(this), btn = form.find('button[type="submit"]');
        btn.prop('disabled', true);
        btn.find('.btn-text').addClass('d-none');
        btn.find('.btn-loader').removeClass('d-none');

        $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: form.serialize(),
            success: function(res) {
                if (res.status === 200) {
                    toastr.success(res.message);
                    $('#addPlanModal').modal('hide');
                    setTimeout(() => location.reload(), 1200);
                }
            },
            error: function(xhr) {
                if (xhr.status === 422) {
                    $.each(xhr.responseJSON.errors, function(k, v) { toastr.error(v[0]); });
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

    // ---- OPEN EDIT MODAL ----
    $(document).on('click', '.edit-plan-btn', function() {
        let id       = $(this).data('id');
        let name     = $(this).data('name');
        let price    = $(this).data('price');
        let duration = $(this).data('duration');
        let status   = $(this).data('status');

        $('#edit-plan-id').val(id);
        $('#edit-plan-name').val(name);
        $('#edit-plan-price').val(price);
        $('#edit-plan-duration').val(duration);
        $('#edit-plan-status').prop('checked', status == 1);
        $('#edit-plan-form').attr('action', "{{ url('admin/plans') }}/" + id);
        $('#editPlanModal').modal('show');
    });

    // ---- UPDATE PLAN ----
    $('#edit-plan-form').on('submit', function(e) {
        e.preventDefault();
        let form = $(this), btn = form.find('button[type="submit"]');
        btn.prop('disabled', true);
        btn.find('.btn-text').addClass('d-none');
        btn.find('.btn-loader').removeClass('d-none');

        $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: form.serialize(),
            success: function(res) {
                if (res.status === 200) {
                    toastr.success(res.message);
                    $('#editPlanModal').modal('hide');
                    setTimeout(() => location.reload(), 1200);
                }
            },
            error: function(xhr) {
                if (xhr.status === 422) {
                    $.each(xhr.responseJSON.errors, function(k, v) { toastr.error(v[0]); });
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

    // ---- TOGGLE STATUS ----
    $(document).on('change', '.plan-status-toggle', function() {
        let id = $(this).data('id'), chk = $(this);
        $.ajax({
            url: "{{ url('admin/plans') }}/" + id + "/toggle-status",
            method: 'POST',
            data: { _token: csrfToken },
            success: function(res) { toastr.success(res.message); },
            error: function() {
                toastr.error("{{ ___('Failed to update status') }}");
                chk.prop('checked', !chk.prop('checked'));
            }
        });
    });

    // ---- DELETE PLAN ----
    $(document).on('click', '.delete-plan-btn', function() {
        let id = $(this).data('id'), name = $(this).data('name');
        Swal.fire({
            title: "{{ ___('Delete Plan?') }}",
            text: "{{ ___('Are you sure you want to delete plan') }}: " + name + "?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ff2d55',
            cancelButtonColor: '#8e8e93',
            confirmButtonText: "{{ ___('Yes, Delete') }}",
            cancelButtonText: "{{ ___('Cancel') }}",
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('admin/plans') }}/" + id,
                    method: 'POST',
                    data: { _token: csrfToken, _method: 'DELETE' },
                    success: function(res) {
                        if (res.status === 200) {
                            toastr.success(res.message);
                            $('#plan-card-' + id).fadeOut(400, function() { $(this).remove(); });
                        }
                    },
                    error: function(xhr) {
                        if (xhr.status === 422) {
                            toastr.error(xhr.responseJSON.message);
                        } else {
                            toastr.error("{{ ___('Failed to delete plan') }}");
                        }
                    }
                });
            }
        });
    });
});
</script>
@endpush
