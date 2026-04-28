@extends('tenant.layouts.master')

@section('title', ___('Departments'))

@section('page_title', ___('Departments'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('HR') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Departments') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <!-- Add Button -->
        @can('manage departments')
        <div class="d-flex mb-3">
            <button type="button" class="btn btn-success btn-add" style="border-radius: 50rem; padding: 0.75rem 1.5rem;">
                <i class="fas fa-plus"></i> {{ ___('Add Department') }}
            </button>
        </div>
        @endcan

        <div class="card card-modern">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead style="background: rgba(0,0,0,0.02);">
                            <tr>
                                <th class="border-top-0">#</th>
                                <th class="border-top-0">{{ ___('Name') }}</th>
                                <th class="border-top-0">{{ ___('Created At') }}</th>
                                <th class="border-top-0" style="width: 150px;">{{ ___('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($departments as $dept)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="font-weight-bold">{{ $dept->name }}</td>
                                <td>{{ $dept->created_at->format('Y-m-d') }}</td>
                                <td>
                                    <div class="btn-group">
                                        @can('manage departments')
                                        <button data-id="{{ $dept->id }}" class="btn btn-circle btn-circle-info mx-1 btn-edit" title="{{ ___('Edit') }}">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button data-id="{{ $dept->id }}" class="btn btn-circle btn-circle-danger mx-1 btn-delete" title="{{ ___('Delete') }}">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">{{ ___('No departments found.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Form Modal -->
<div class="modal fade" id="formModal" tabindex="-1" role="dialog" aria-hidden="true" style="backdrop-filter: blur(5px);">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: var(--radius-lg); border: 1px solid var(--glass-border); box-shadow: var(--card-shadow);">
            <div class="modal-header border-bottom-0">
                <h5 class="modal-title font-weight-bold" id="modalTitle">{{ ___('Add Department') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            
            <form id="ajaxForm">
                <div class="modal-body pb-0">
                    <div id="formErrors" class="alert alert-danger d-none" style="border-radius: var(--radius-md)"></div>
                    <input type="hidden" name="id" id="row_id">
                    
                    <div class="form-group form-group-modern">
                        <label for="name_en">{{ ___('Name (English)') }} <span class="text-danger">*</span></label>
                        <input type="text" name="name[en]" id="name_en" class="form-control form-control-modern" placeholder="e.g. Sales" required>
                    </div>

                    <div class="form-group form-group-modern">
                        <label for="name_ar">{{ ___('Name (Arabic)') }} <span class="text-danger">*</span></label>
                        <input type="text" name="name[ar]" id="name_ar" class="form-control form-control-modern" dir="rtl" placeholder="مثلاً: المبيعات" required>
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
        store: "{{ route('tenant.hr.departments.store') }}",
        update: "{{ route('tenant.hr.departments.update', ':id') }}",
        edit: "{{ route('tenant.hr.departments.edit', ':id') }}",
        destroy: "{{ route('tenant.hr.departments.destroy', ':id') }}"
    };

    $.ajaxSetup({
        headers: {'X-CSRF-TOKEN': '{{ csrf_token() }}'}
    });

    // Open Add Modal
    $('.btn-add').click(function() {
        $('#ajaxForm')[0].reset();
        $('#row_id').val('');
        $('#formErrors').addClass('d-none');
        $('#modalTitle').text("{{ ___('Add Department') }}");
        $('#formModal').modal('show');
    });

    // Open Edit Modal
    $('.btn-edit').click(function() {
        let id = $(this).data('id');
        let url = urls.edit.replace(':id', id);
        let btn = $(this);
        
        btn.html('<i class="fas fa-spinner fa-spin"></i>').prop('disabled', true);
        
        $.get(url, function(res) {
            $('#ajaxForm')[0].reset();
            $('#formErrors').addClass('d-none');
            $('#modalTitle').text("{{ ___('Edit Department') }}");
            
            $('#row_id').val(res.data.id);
            if(res.data.name_translations) {
                $('#name_en').val(res.data.name_translations.en);
                $('#name_ar').val(res.data.name_translations.ar);
            }
            
            $('#formModal').modal('show');
            btn.html('<i class="fas fa-edit"></i>').prop('disabled', false);
        }).fail(function() {
            btn.html('<i class="fas fa-edit"></i>').prop('disabled', false);
        });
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
                toastr.success(response.message);
                $('#formModal').modal('hide');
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
                    toastr.error(xhr.responseJSON.message || "{{ ___('Something went wrong') }}");
                }
            }
        });
    });

    // Delete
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
