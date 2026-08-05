@extends('tenant.layouts.master')

@section('title', ___('Employees Management'))

@section('page_title', ___('Employees'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('HR') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Employees') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        @can('manage employees')
        <div class="d-flex mb-3">
            <button type="button" class="btn btn-modern-primary btn-add">
                <i class="fas fa-plus"></i> {{ ___('Add Employee') }}
            </button>
        </div>
        @endcan

        <div class="card card-modern">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead style="background: rgba(0,0,0,0.02);">
                            <tr>
                                <th class="border-top-0">{{ ___('Employee') }}</th>
                                <th class="border-top-0">{{ ___('Department') }}</th>
                                <th class="border-top-0">{{ ___('Salary') }}</th>
                                <th class="border-top-0">{{ ___('Joined At') }}</th>
                                <th class="border-top-0">{{ ___('Status') }}</th>
                                <th class="border-top-0" style="width: 150px;">{{ ___('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($employees as $emp)
                            <tr>
                                <td>
                                    <div class="font-weight-bold">{{ $emp->name }}</div>
                                    <div class="small text-muted">{{ $emp->job_title }}</div>
                                </td>
                                <td><span class="badge badge-light px-2">{{ $emp->department ? $emp->department->name : '---' }}</span></td>
                                <td class="font-weight-bold text-primary">{{ number_format($emp->basic_salary, 3) }}</td>
                                <td>{{ $emp->joined_at }}</td>
                                <td>
                                    @if($emp->status === 'active')
                                        <span class="badge badge-soft-success px-2">{{ strtoupper(___($emp->status)) }}</span>
                                    @else
                                        <span class="badge badge-soft-secondary px-2">{{ strtoupper(___($emp->status)) }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="btn-group">
                                        @can('manage employees')
                                        <button data-id="{{ $emp->id }}" class="btn btn-circle btn-circle-info mx-1 btn-edit" title="{{ ___('Edit') }}">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button data-id="{{ $emp->id }}" class="btn btn-circle btn-circle-danger mx-1 btn-delete" title="{{ ___('Delete') }}">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">{{ ___('No employees found.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($employees->hasPages())
            <div class="card-footer bg-white border-top-0 d-flex justify-content-center">
                {{ $employees->links('pagination::bootstrap-4') }}
            </div>
            @endif
        </div>
    </div>
</div>

<!-- Form Modal -->
<div class="modal fade" id="formModal" tabindex="-1" role="dialog" aria-hidden="true" style="backdrop-filter: blur(5px);">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: var(--radius-lg); border: 1px solid var(--glass-border); box-shadow: var(--card-shadow);">
            <div class="modal-header border-bottom-0">
                <h5 class="modal-title font-weight-bold" id="modalTitle">{{ ___('Add Employee') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form id="ajaxForm">
                <div class="modal-body pb-0">
                    <div id="formErrors" class="alert alert-danger d-none" style="border-radius: var(--radius-md)"></div>
                    <input type="hidden" name="id" id="row_id">

                    <div class="form-group form-group-modern">
                        <label for="name">{{ ___('Full Name') }} <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control form-control-modern" required>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group form-group-modern">
                            <label for="job_title">{{ ___('Job Title') }}</label>
                            <input type="text" name="job_title" id="job_title" class="form-control form-control-modern">
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label for="department_id">{{ ___('Department') }}</label>
                            <select name="department_id" id="department_id" class="form-control form-control-modern">
                                <option value="">-- {{ ___('Choose') }} --</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group form-group-modern">
                            <label for="basic_salary">{{ ___('Basic Salary') }} <span class="text-danger">*</span></label>
                            <input type="number" step="0.001" min="0" name="basic_salary" id="basic_salary" class="form-control form-control-modern" required>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label for="joined_at">{{ ___('Joined At') }} <span class="text-danger">*</span></label>
                            <input type="date" name="joined_at" id="joined_at" class="form-control form-control-modern" required>
                        </div>
                    </div>

                    <div class="form-group form-group-modern">
                        <label for="status">{{ ___('Status') }} <span class="text-danger">*</span></label>
                        <select name="status" id="status" class="form-control form-control-modern" required>
                            <option value="active">{{ ___('Active') }}</option>
                            <option value="inactive">{{ ___('Inactive') }}</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-top-0 justify-content-start">
                    <button type="submit" class="btn btn-modern-primary" id="btnSave">{{ ___('Save Data') }}</button>
                    <button type="button" class="btn btn-light" data-dismiss="modal" style="border-radius: 50rem;">{{ ___('Cancel') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    const urls = {
        store: "{{ route('tenant.hr.employees.store') }}",
        update: "{{ route('tenant.hr.employees.update', ':id') }}",
        edit: "{{ route('tenant.hr.employees.edit', ':id') }}",
        destroy: "{{ route('tenant.hr.employees.destroy', ':id') }}"
    };

    $.ajaxSetup({
        headers: {'X-CSRF-TOKEN': '{{ csrf_token() }}'}
    });

    $('.btn-add').click(function() {
        $('#ajaxForm')[0].reset();
        $('#row_id').val('');
        $('#formErrors').addClass('d-none');
        $('#modalTitle').text("{{ ___('Add Employee') }}");
        $('#joined_at').val("{{ date('Y-m-d') }}");
        $('#status').val('active');
        $('#formModal').modal('show');
    });

    $('.btn-edit').click(function() {
        let id = $(this).data('id');
        let url = urls.edit.replace(':id', id);
        let btn = $(this);

        btn.html('<i class="fas fa-spinner fa-spin"></i>').prop('disabled', true);

        $.get(url, function(res) {
            $('#ajaxForm')[0].reset();
            $('#formErrors').addClass('d-none');
            $('#modalTitle').text("{{ ___('Edit Employee') }}");

            $('#row_id').val(res.data.id);
            $('#name').val(res.data.name);
            $('#job_title').val(res.data.job_title);
            $('#department_id').val(res.data.department_id || '');
            $('#basic_salary').val(res.data.basic_salary);
            $('#joined_at').val(res.data.joined_at);
            $('#status').val(res.data.status);

            $('#formModal').modal('show');
            btn.html('<i class="fas fa-edit"></i>').prop('disabled', false);
        }).fail(function() {
            btn.html('<i class="fas fa-edit"></i>').prop('disabled', false);
            toastr.error("{{ ___('Something went wrong') }}");
        });
    });

    $('#ajaxForm').on('submit', function(e) {
        e.preventDefault();
        let id = $('#row_id').val();
        let url = id ? urls.update.replace(':id', id) : urls.store;
        let type = id ? 'PUT' : 'POST';

        let btn = $('#btnSave');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> {{ ___('Saving...') }}');
        $('#formErrors').addClass('d-none').html('');

        $.ajax({
            url: url,
            type: type,
            data: $(this).serialize(),
            success: function(response) {
                toastr.success(response.message);
                $('#formModal').modal('hide');
                setTimeout(() => location.reload(), 1000);
            },
            error: function(xhr) {
                btn.prop('disabled', false).text("{{ ___('Save Data') }}");
                if (xhr.status === 422) {
                    let errors = xhr.responseJSON.errors;
                    let html = '<ul>';
                    $.each(errors, function(key, val) {
                        html += '<li>' + val[0] + '</li>';
                    });
                    html += '</ul>';
                    $('#formErrors').removeClass('d-none').html(html);
                } else {
                    toastr.error(xhr.responseJSON.message || "{{ ___('Something went wrong') }}");
                }
            }
        });
    });

    $('.btn-delete').click(function() {
        let id = $(this).data('id');
        let url = urls.destroy.replace(':id', id);
        let btn = $(this);

        confirmDelete(url, function(response) {
            toastr.success(response.message);
            btn.html('<i class="fas fa-spinner fa-spin"></i>').prop('disabled', true);
            setTimeout(() => location.reload(), 1000);
        });
    });
});
</script>
@endpush
