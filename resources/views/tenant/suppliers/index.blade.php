@extends('tenant.layouts.master')

@section('title', ___('Suppliers Management'))

@section('page_title', ___('Suppliers'))
@section('breadcrumb')
    <li class="breadcrumb-item active">{{ ___('Suppliers') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <!-- Add Button -->
        <div class="d-flex mb-3">
            <button type="button" class="btn btn-success btn-add" style="border-radius: 50rem; padding: 0.75rem 1.5rem;">
                <i class="fas fa-plus"></i> {{ ___('Add Supplier') }}
            </button>
        </div>

        <!-- Filters -->
        <div class="card card-modern mb-4">
            <div class="card-body">
                <form action="{{ route('tenant.suppliers.index') }}" method="GET">
                    <div class="row align-items-end">
                        <div class="col-md-6 form-group-modern">
                            <label>{{ ___('Search Supplier') }}</label>
                            <input type="text" name="search" class="form-control form-control-modern" placeholder="{{ ___('Name, Phone, Email...') }}" value="{{ request('search') }}">
                        </div>
                        <div class="col-md-6 mb-1 d-flex">
                            <button type="submit" class="btn btn-modern-primary ml-2">
                                <i class="fas fa-search"></i> {{ ___('Search') }}
                            </button>
                            <a href="{{ route('tenant.suppliers.index') }}" class="btn btn-light ml-2" style="border-radius: 50%; width: 44px; height: 44px; display: flex; align-items: center; justify-content: center; border: 1px solid var(--glass-border);" title="{{ ___('Clear Filter') }}">
                                <i class="fas fa-sync-alt text-muted"></i>
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- List Table -->
        <div class="card card-modern">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead style="background: rgba(0,0,0,0.02);">
                            <tr>
                                <th class="border-top-0">{{ ___('Supplier Name') }}</th>
                                <th class="border-top-0">{{ ___('Contact Info') }}</th>
                                <th class="border-top-0">{{ ___('Balance') }}</th>
                                <th class="border-top-0">{{ ___('Status') }}</th>
                                <th class="border-top-0" style="width: 150px;">{{ ___('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($suppliers as $supplier)
                            <tr>
                                <td>
                                    <div class="font-weight-bold">{{ $supplier->name }}</div>
                                    <div class="text-muted small">{{ ___('Tax No:') }} {{ $supplier->tax_number ?? '-' }}</div>
                                </td>
                                <td>
                                    <div><i class="fas fa-phone mr-1 small"></i> {{ $supplier->phone ?? '-' }}</div>
                                    <div class="text-muted small"><i class="fas fa-envelope mr-1 small"></i> {{ $supplier->email ?? '-' }}</div>
                                </td>
                                <td>
                                    <span class="badge badge-pill {{ $supplier->current_balance > 0 ? 'badge-soft-danger' : 'badge-soft-success' }}">
                                        {{ number_format($supplier->current_balance, 2) }}
                                    </span>
                                </td>
                                <td>
                                    <div class="custom-control custom-switch custom-switch-md">
                                        <input type="checkbox" class="custom-control-input status-toggle" 
                                               id="statusSwitch{{ $supplier->id }}" 
                                               data-id="{{ $supplier->id }}"
                                               {{ $supplier->status ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="statusSwitch{{ $supplier->id }}" title="{{ $supplier->status ? ___('Active') : ___('Inactive') }}"></label>
                                    </div>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <button data-id="{{ $supplier->id }}" class="btn btn-circle btn-circle-info mx-1 btn-edit" title="{{ ___('Edit') }}">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button data-id="{{ $supplier->id }}" class="btn btn-circle btn-circle-danger mx-1 btn-delete" title="{{ ___('Delete') }}">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">{{ ___('No suppliers found.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white border-top-0 d-flex justify-content-center">
                {{ $suppliers->links('pagination::bootstrap-4') }}
            </div>
        </div>
    </div>
</div>

<!-- Form Modal -->
<div class="modal fade" id="formModal" tabindex="-1" role="dialog" aria-hidden="true" style="backdrop-filter: blur(5px);">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content" style="border-radius: var(--radius-lg); border: 1px solid var(--glass-border); box-shadow: var(--card-shadow);">
            <div class="modal-header border-bottom-0">
                <h5 class="modal-title font-weight-bold" id="modalTitle">{{ ___('Add Supplier') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            
            <form id="ajaxForm">
                <div class="modal-body pb-0">
                    <div id="formErrors" class="alert alert-danger d-none" style="border-radius: var(--radius-md)"></div>
                    <input type="hidden" name="id" id="row_id">
                    
                    <div class="row">
                        <div class="col-md-6 form-group form-group-modern">
                            <label for="name">{{ ___('Supplier Name') }} <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" class="form-control form-control-modern" required>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label for="contact_name">{{ ___('Contact Person') }}</label>
                            <input type="text" name="contact_name" id="contact_name" class="form-control form-control-modern">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group form-group-modern">
                            <label for="phone">{{ ___('Phone') }}</label>
                            <input type="text" name="phone" id="phone" class="form-control form-control-modern">
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label for="email">{{ ___('Email') }}</label>
                            <input type="email" name="email" id="email" class="form-control form-control-modern">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group form-group-modern">
                            <label for="tax_number">{{ ___('Tax Number') }}</label>
                            <input type="text" name="tax_number" id="tax_number" class="form-control form-control-modern">
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label for="status">{{ ___('Status') }} <span class="text-danger">*</span></label>
                            <select name="status" id="status" class="form-control form-control-modern select2" required>
                                <option value="1">{{ ___('Active') }}</option>
                                <option value="0">{{ ___('Inactive') }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group form-group-modern">
                        <label for="address">{{ ___('Address') }}</label>
                        <textarea name="address" id="address" rows="2" class="form-control form-control-modern"></textarea>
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
        store: "{{ route('tenant.suppliers.store') }}",
        update: "{{ route('tenant.suppliers.update', ':id') }}",
        edit: "{{ route('tenant.suppliers.edit', ':id') }}",
        destroy: "{{ route('tenant.suppliers.destroy', ':id') }}"
    };

    $.ajaxSetup({
        headers: {'X-CSRF-TOKEN': '{{ csrf_token() }}'}
    });

    // Form Submit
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
                $('#formModal').modal('hide');
                toastr.success(response.message);
                setTimeout(() => location.reload(), 1000);
            },
            error: function(xhr) {
                btn.prop('disabled', false).text("{{ ___('Save Data') }}");
                if(xhr.status === 422) {
                    let errors = xhr.responseJSON.errors;
                    let html = '<ul>';
                    $.each(errors, function(key, val) {
                        html += '<li>'+val[0]+'</li>';
                    });
                    html += '</ul>';
                    $('#formErrors').removeClass('d-none').html(html);
                } else {
                    toastr.error("{{ ___('System error.') }}");
                }
            }
        });
    });

    // Open Add Modal
    $('.btn-add').click(function() {
        $('#ajaxForm')[0].reset();
        $('#row_id').val('');
        $('#status').val('1').trigger('change');
        $('#formErrors').addClass('d-none');
        $('#modalTitle').text("{{ ___('Add Supplier') }}");
        $('#formModal').modal('show');
    });

    // Open Edit Modal
    $('.btn-edit').click(function() {
        let id = $(this).data('id');
        let url = urls.edit.replace(':id', id);
        $(this).html('<i class="fas fa-spinner fa-spin"></i>');
        
        $.get(url, function(res) {
            $('#ajaxForm')[0].reset();
            $('#formErrors').addClass('d-none');
            $('#modalTitle').text("{{ ___('Edit Supplier') }}");
            
            // Populate data
            $('#row_id').val(res.data.id);
            $('#name').val(res.data.name);
            $('#contact_name').val(res.data.contact_name);
            $('#phone').val(res.data.phone);
            $('#email').val(res.data.email);
            $('#tax_number').val(res.data.tax_number);
            $('#address').val(res.data.address);
            $('#status').val(res.data.status).trigger('change');
            
            $('#formModal').modal('show');
            $(`[data-id="${id}"]`).html('<i class="fas fa-edit"></i>');
        }).fail(function() {
            toastr.error("{{ ___('Unable to fetch data.') }}");
            $(`[data-id="${id}"]`).html('<i class="fas fa-edit"></i>');
        });
    });

    // Delete
    $('.btn-delete').click(function() {
        if(!confirm("{{ ___('Are you sure you want to delete?') }}")) return false;
        let id = $(this).data('id');
        let url = urls.destroy.replace(':id', id);
        $(this).html('<i class="fas fa-spinner fa-spin"></i>').prop('disabled', true);
        $.ajax({
            url: url,
            type: 'DELETE',
            success: function(response) {
                toastr.success(response.message);
                setTimeout(() => location.reload(), 1000);
            },
            error: function() {
                toastr.error("{{ ___('Error occurred.') }}");
                $(`[data-id="${id}"]`).html('<i class="fas fa-trash-alt"></i>').prop('disabled', false);
            }
        });
    });

    // Toggle Status
    $(document).on('change', '.status-toggle', function() {
        let id = $(this).data('id');
        let checkbox = $(this);
        let url = "{{ route('tenant.suppliers.toggle-status', ':id') }}".replace(':id', id);
        $.ajax({
            url: url,
            type: 'POST',
            success: function(response) { toastr.success(response.message); },
            error: function() {
                toastr.error("{{ ___('Failed') }}");
                checkbox.prop('checked', !checkbox.prop('checked'));
            }
        });
    });
});
</script>
@endpush
