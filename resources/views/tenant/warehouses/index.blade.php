@extends('tenant.layouts.master')

@section('title', ___('Warehouses'))

@section('page_title', ___('Warehouses'))
@section('breadcrumb')
    <li class="breadcrumb-item active">{{ ___('Warehouses') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <!-- Add Button -->
        <div class="d-flex mb-3">
            <button type="button" class="btn btn-success btn-add" style="border-radius: 50rem; padding: 0.75rem 1.5rem;">
                <i class="fas fa-plus"></i> {{ ___('Add Warehouse') }}
            </button>
        </div>
        <!-- Filters -->
        <div class="card card-modern mb-4">
            <div class="card-body">
                <form action="{{ route('tenant.warehouses.index') }}" method="GET">
                    <div class="row align-items-end">
                        <div class="col-md-4 form-group-modern">
                            <label>{{ ___('Search by Name or Location') }}</label>
                            <input type="text" name="search" class="form-control form-control-modern" placeholder="{{ ___('Search...') }}" value="{{ request('search') }}">
                        </div>
                        <div class="col-md-3 form-group-modern">
                            <label>{{ ___('Status') }}</label>
                            <select name="status" class="form-control form-control-modern select2">
                                <option value="">{{ ___('All') }}</option>
                                <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>{{ ___('Active') }}</option>
                                <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>{{ ___('Inactive') }}</option>
                            </select>
                        </div>
                        <div class="col-md-5 mb-1 d-flex">
                            <button type="submit" class="btn btn-modern-primary ml-2">
                                <i class="fas fa-search"></i> {{ ___('Search') }}
                            </button>
                            <a href="{{ route('tenant.warehouses.index') }}" class="btn btn-light ml-2" style="border-radius: 50%; width: 44px; height: 44px; display: flex; align-items: center; justify-content: center; border: 1px solid var(--glass-border);" title="{{ ___('Clear Filter') }}">
                                <i class="fas fa-sync-alt text-muted"></i>
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card card-modern">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead style="background: rgba(0,0,0,0.02);">
                            <tr>
                                <th class="border-top-0">#</th>
                                <th class="border-top-0">{{ ___('Warehouse Name') }}</th>
                                <th class="border-top-0">{{ ___('Location') }}</th>
                                <th class="border-top-0">{{ ___('Status') }}</th>
                                <th class="border-top-0" style="width: 180px;">{{ ___('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($warehouses as $warehouse)
                            <tr>
                                <td>{{ $loop->iteration + ($warehouses->currentPage() - 1) * $warehouses->perPage() }}</td>
                                <td class="font-weight-bold">{{ $warehouse->name }}</td>
                                <td>{{ $warehouse->location ?? '-' }}</td>
                                <td>
                                    <div class="custom-control custom-switch custom-switch-md">
                                        <input type="checkbox" class="custom-control-input status-toggle" 
                                               id="statusSwitch{{ $warehouse->id }}" 
                                               data-id="{{ $warehouse->id }}"
                                               {{ $warehouse->status ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="statusSwitch{{ $warehouse->id }}" title="{{ $warehouse->status ? ___('Active') : ___('Inactive') }}"></label>
                                    </div>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <a href="{{ route('tenant.warehouses.show', $warehouse->id) }}" class="btn btn-circle btn-circle-danger mx-1" title="{{ ___('View Details') }}" style="color: #6c757d!important; border-color: #6c757d!important;">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <button data-id="{{ $warehouse->id }}" class="btn btn-circle btn-circle-info mx-1 btn-edit" title="{{ ___('Edit') }}">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button data-id="{{ $warehouse->id }}" class="btn btn-circle btn-circle-danger mx-1 btn-delete" title="{{ ___('Delete') }}">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">{{ ___('No warehouses found.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($warehouses->hasPages())
            <div class="card-footer bg-white border-top-0 d-flex justify-content-center">
                {{ $warehouses->links('pagination::bootstrap-4') }}
            </div>
            @endif
        </div>
    </div>
</div>

<!-- Form Modal -->
<div class="modal fade" id="formModal" tabindex="-1" role="dialog" aria-hidden="true" style="backdrop-filter: blur(5px);">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content" style="border-radius: var(--radius-lg); border: 1px solid var(--glass-border); box-shadow: var(--card-shadow);">
            <div class="modal-header border-bottom-0">
                <h5 class="modal-title font-weight-bold" id="modalTitle">{{ ___('Add Warehouse') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            
            <form id="ajaxForm">
                <div class="modal-body pb-0">
                    <div id="formErrors" class="alert alert-danger d-none" style="border-radius: var(--radius-md)"></div>
                    <input type="hidden" name="id" id="row_id">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group form-group-modern">
                                <label for="name_en">{{ ___('Name (English)') }} <span class="text-danger">*</span></label>
                                <input type="text" name="name[en]" id="name_en" class="form-control form-control-modern" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group form-group-modern">
                                <label for="name_ar">{{ ___('Name (Arabic)') }} <span class="text-danger">*</span></label>
                                <input type="text" name="name[ar]" id="name_ar" class="form-control form-control-modern" dir="rtl" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group form-group-modern">
                                <label for="location_en">{{ ___('Location (English)') }}</label>
                                <input type="text" name="location[en]" id="location_en" class="form-control form-control-modern">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group form-group-modern">
                                <label for="location_ar">{{ ___('Location (Arabic)') }}</label>
                                <input type="text" name="location[ar]" id="location_ar" class="form-control form-control-modern" dir="rtl">
                            </div>
                        </div>
                    </div>

                    <div class="form-group form-group-modern">
                        <label for="status">{{ ___('Status') }} <span class="text-danger">*</span></label>
                        <select name="status" id="status" class="form-control form-control-modern select2" required>
                            <option value="1">{{ ___('Active') }}</option>
                            <option value="0">{{ ___('Inactive') }}</option>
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
        store: "{{ route('tenant.warehouses.store') }}",
        update: "{{ route('tenant.warehouses.update', ':id') }}",
        edit: "{{ route('tenant.warehouses.edit', ':id') }}",
        destroy: "{{ route('tenant.warehouses.destroy', ':id') }}"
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
        $('#formErrors').addClass('d-none');
        $('#modalTitle').text("{{ ___('Add Warehouse') }}");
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
            $('#modalTitle').text("{{ ___('Edit Warehouse') }}");
            
            // Populate data
            $('#row_id').val(res.data.id);
            if(res.data.name_translations) {
                $('#name_en').val(res.data.name_translations.en);
                $('#name_ar').val(res.data.name_translations.ar);
            }
            if(res.data.location_translations) {
                $('#location_en').val(res.data.location_translations.en);
                $('#location_ar').val(res.data.location_translations.ar);
            }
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
            error: function(xhr) {
                toastr.error("{{ ___('Error occurred during deletion.') }}");
                $(`[data-id="${id}"]`).html('<i class="fas fa-trash-alt"></i>').prop('disabled', false);
            }
        });
    });

    // Toggle Status
    $(document).on('change', '.status-toggle', function() {
        let id = $(this).data('id');
        let checkbox = $(this);
        let url = "{{ route('tenant.warehouses.toggle-status', ':id') }}".replace(':id', id);
        
        $.ajax({
            url: url,
            type: 'POST',
            success: function(response) {
                toastr.success(response.message);
                checkbox.siblings('label').attr('title', checkbox.prop('checked') ? "{{ ___('Active') }}" : "{{ ___('Inactive') }}");
            },
            error: function() {
                toastr.error("{{ ___('Failed to update status') }}");
                checkbox.prop('checked', !checkbox.prop('checked')); // Revert
            }
        });
    });
});
</script>
@endpush
