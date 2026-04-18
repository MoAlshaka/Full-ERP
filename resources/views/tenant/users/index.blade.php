@extends('tenant.layouts.master')

@section('title', ___('Staff Management'))
@section('page_title', ___('Staff Management'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.dashboard') }}">{{ ___('Dashboard') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Staff') }}</li>
@endsection

@section('content')
<div class="container-fluid animate-fade-in">
    <!-- Page Header -->
    <div class="row mb-4 align-items-center">
        <div class="col-md-6">
            <h2 class="font-weight-bold text-dark mb-1" style="font-family: 'Outfit', sans-serif;">{{ ___('Staff Management') }}</h2>
            <p class="text-muted">{{ ___('Manage your team members, roles and platform accessibility.') }}</p>
        </div>
        <div class="col-md-6 text-right">
            <button type="button" class="btn btn-modern-primary btn-lg shadow-sm px-4" data-toggle="modal" data-target="#addUserModal">
                <i class="fas fa-user-plus mr-2"></i> {{ ___('Add New Member') }}
            </button>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="card card-modern mb-4 bg-white border-0 shadow-sm">
        <div class="card-body p-3">
            <form id="filter-form" action="{{ route('tenant.users.index') }}" method="GET">
                <div class="row align-items-end">
                    <div class="col-md-8 mb-3 mb-md-0">
                        <label class="font-weight-600 text-muted mb-2"><i class="fas fa-search mr-1"></i> {{ ___('Search for Member') }}</label>
                        <div class="input-group shadow-none border rounded-pill overflow-hidden bg-light">
                            <div class="input-group-prepend border-0">
                                <span class="input-group-text bg-transparent border-0"><i class="fas fa-user text-primary"></i></span>
                            </div>
                            <input type="text" name="search" class="form-control border-0 bg-transparent py-4" placeholder="{{ ___('Name or email address...') }}" value="{{ request('search') }}">
                        </div>
                    </div>
                    <div class="col-md-4 mb-3 mb-md-0 d-flex">
                        <button type="submit" class="btn btn-primary flex-fill rounded-pill shadow-sm py-2">
                            <i class="fas fa-filter mr-1"></i> {{ ___('Filter') }}
                        </button>
                        <a href="{{ route('tenant.users.index') }}" class="btn btn-outline-secondary rounded-pill shadow-sm py-2 ml-2 d-flex align-items-center justify-content-center" style="width: 50px;" title="{{ ___('Reset Filters') }}">
                            <i class="fas fa-undo"></i>
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Users Table -->
    <div class="card card-modern shadow-lg border-0 overflow-hidden">
        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 font-weight-bold text-dark">
                <i class="fas fa-users-cog mr-2 text-primary"></i> {{ ___('All Members') }} 
                <span class="badge badge-soft-primary ml-2 px-3">{{ $users->total() }}</span>
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="py-3 px-4 text-muted small text-uppercase" style="width: 60px">#</th>
                            <th class="py-3 px-4 text-muted small text-uppercase">{{ ___('Full Name') }}</th>
                            <th class="py-3 px-4 text-muted small text-uppercase">{{ ___('Contact Email') }}</th>
                            <th class="py-3 px-4 text-muted small text-uppercase text-center">{{ ___('Roles') }}</th>
                            <th class="py-3 px-4 text-muted small text-uppercase">{{ ___('Joined At') }}</th>
                            <th class="py-3 px-4 text-muted small text-uppercase text-right" style="width: 150px">{{ ___('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody id="users-tbody">
                        @forelse($users as $user)
                        <tr id="user-row-{{ $user->id }}" class="transition-all hover-bg-light">
                            <td class="px-4 font-weight-bold text-muted">{{ $loop->iteration + ($users->currentPage() - 1) * $users->perPage() }}</td>
                            <td class="px-4">
                                <div class="d-flex align-items-center">
                                    <div class="avatar-sm mr-3 bg-primary-soft text-primary rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px; font-weight: 700;">
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="font-weight-bold text-dark h6 mb-0">{{ $user->name }}</div>
                                        <small class="text-muted">{{ ___('UID:') }} {{ $user->id }}</small>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4">
                                <span class="bg-light px-2 py-1 rounded text-primary small font-weight-600">{{ $user->email }}</span>
                            </td>
                            <td class="px-4 text-center">
                                @forelse($user->roles as $role)
                                    <span class="badge badge-soft-purple badge-pill px-3 py-2">
                                        {{ $role->name }}
                                    </span>
                                @empty
                                    <span class="badge badge-soft-secondary badge-pill px-3 py-2">{{ ___('No Role') }}</span>
                                @endforelse
                            </td>
                            <td class="px-4 text-muted small">
                                <i class="far fa-calendar-alt mr-1"></i> {{ $user->created_at->format('Y-m-d') }}
                            </td>
                            <td class="px-4 text-right">
                                <div class="btn-group">
                                    <button type="button" class="btn btn-circle btn-circle-info edit-btn mr-2" 
                                            data-id="{{ $user->id }}"
                                            data-name="{{ $user->name }}"
                                            data-email="{{ $user->email }}"
                                            title="{{ ___('Edit') }}">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    @if($user->id !== auth()->id())
                                    <button type="button" class="btn btn-circle btn-circle-danger delete-btn" 
                                            data-id="{{ $user->id }}"
                                            title="{{ ___('Delete') }}">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <div class="empty-state">
                                    <i class="fas fa-user-slash fa-4x text-light mb-3"></i>
                                    <h5 class="text-muted">{{ ___('No members found.') }}</h5>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($users->hasPages())
            <div class="card-footer bg-white border-top py-3 d-flex justify-content-center">
                {{ $users->appends(request()->query())->links() }}
            </div>
        @endif
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODALS -->
<!-- ========================================================================= -->

<!-- Add User Modal -->
<div class="modal fade animate-fade-in" id="addUserModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg rounded-xl overflow-hidden">
            <div class="modal-header border-0 bg-primary text-white p-4">
                <h5 class="modal-title font-weight-bold mb-0">
                    <i class="fas fa-user-plus mr-2"></i> {{ ___('Add New Member') }}
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="add-user-form" action="{{ route('tenant.users.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4 bg-light-soft">
                    <div class="form-group mb-3">
                        <label class="font-weight-600 mb-2">{{ ___('Full Name') }} <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-pill" placeholder="{{ ___('Ex: Ahmed Ali') }}" required>
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-weight-600 mb-2">{{ ___('Email Address') }} <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control form-control-pill" placeholder="{{ ___('email@example.com') }}" required>
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-weight-600 mb-2">{{ ___('Password') }} <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control form-control-pill" required minlength="8">
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-600 mb-2">{{ ___('Assign Roles') }}</label>
                        <select name="roles[]" class="form-control form-control-pill select2" multiple>
                            @foreach(\Spatie\Permission\Models\Role::where('tenant_id', auth()->user()->tenant_id)->get() as $role)
                                <option value="{{ $role->name }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 bg-white">
                    <button type="button" class="btn btn-light px-4 rounded-pill" data-dismiss="modal">{{ ___('Cancel') }}</button>
                    <button type="submit" class="btn btn-modern-primary px-5 shadow">
                        <span class="btn-text">{{ ___('Save Member') }}</span>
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
    .bg-light-soft { background-color: #fcfdfe; }
    .text-primary { color: #6366f1 !important; }
    .badge-soft-purple { background-color: #f3e8ff; color: #7e22ce; }
    .badge-soft-primary { background-color: #e0e7ff; color: #4338ca; }
    .badge-soft-secondary { background-color: #f1f5f9; color: #475569; }
    .font-weight-600 { font-weight: 600; }
    .rounded-xl { border-radius: 1.25rem !important; }
    .hover-bg-light:hover { background-color: #f8fafc; }
    .transition-all { transition: all 0.3s ease; }

    [dir="rtl"] .modal-header .close { margin: 0; order: -1; }
    [dir="rtl"] .modal-header .modal-title { margin: 0; text-align: right; flex: 1; }
</style>
@endpush

@push('scripts')
<script>
    $(document).ready(function() {
        const csrfToken = "{{ csrf_token() }}";

        // Select2 Initializer
        $('.select2').select2({
            theme: 'bootstrap4',
            width: '100%',
            placeholder: "{{ ___('Select roles...') }}"
        });

        // Add User AJAX
        $('#add-user-form').on('submit', function(e) {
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
                        $('#addUserModal').modal('hide');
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

        // Delete AJAX
        $(document).on('click', '.delete-btn', function() {
            let id = $(this).data('id');
            Swal.fire({
                title: "{{ ___('Are you sure?') }}",
                text: "{{ ___('This user will be permanently removed from your team.') }}",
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
                        url: "{{ url('tenant/users') }}/" + id,
                        method: 'POST',
                        data: {
                            _token: csrfToken,
                            _method: "DELETE"
                        },
                        success: function(response) {
                            if (response.status === 200) {
                                toastr.success(response.message);
                                $('#user-row-' + id).fadeOut(400, function() {
                                    $(this).remove();
                                });
                            }
                        },
                        error: function(xhr) {
                            toastr.error("{{ ___('Failed to delete user') }}");
                        }
                    });
                }
            });
        });
    });
</script>
@endpush
