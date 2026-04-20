@extends('tenant.layouts.master')

@section('title', ___('Products'))

@section('page_title', ___('Products'))
@section('breadcrumb')
    <li class="breadcrumb-item active">{{ ___('Products') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <!-- Add Button -->
        <div class="d-flex mb-3">
            <button type="button" class="btn btn-success btn-add" style="border-radius: 50rem; padding: 0.75rem 1.5rem;">
                <i class="fas fa-plus"></i> {{ ___('Add Product') }}
            </button>
        </div>
        <!-- Filters -->
        <div class="card card-modern mb-4">
            <div class="card-body">
                <form action="{{ route('tenant.products.index') }}" method="GET">
                    <div class="row align-items-end">
                        <div class="col-md-3 form-group-modern">
                            <label>{{ ___('Search (Name, SKU, Barcode)') }}</label>
                            <input type="text" name="search" class="form-control form-control-modern" placeholder="{{ ___('Search...') }}" value="{{ request('search') }}">
                        </div>
                        <div class="col-md-3 form-group-modern">
                            <label>{{ ___('Category') }}</label>
                            <select name="category_id" class="form-control form-control-modern select2">
                                <option value="">{{ ___('All') }}</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 form-group-modern">
                            <label>{{ ___('Status') }}</label>
                            <select name="status" class="form-control form-control-modern select2">
                                <option value="">{{ ___('All') }}</option>
                                <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>{{ ___('Active') }}</option>
                                <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>{{ ___('Inactive') }}</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-1 d-flex">
                            <button type="submit" class="btn btn-modern-primary ml-2">
                                <i class="fas fa-search"></i> {{ ___('Search') }}
                            </button>
                            <a href="{{ route('tenant.products.index') }}" class="btn btn-light ml-2" style="border-radius: 50%; width: 44px; height: 44px; display: flex; align-items: center; justify-content: center; border: 1px solid var(--glass-border);" title="{{ ___('Clear Filter') }}">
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
                                <th class="border-top-0">SKU</th>
                                <th class="border-top-0">{{ ___('Product') }}</th>
                                <th class="border-top-0">{{ ___('Category & Brand') }}</th>
                                <th class="border-top-0">{{ ___('Price') }}</th>
                                <th class="border-top-0">{{ ___('Status') }}</th>
                                <th class="border-top-0" style="width: 180px;">{{ ___('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($products as $product)
                            <tr>
                                <td><span class="badge badge-soft-primary px-2 py-1">{{ $product->sku }}</span></td>
                                <td>
                                    <div class="font-weight-bold">{{ $product->name }}</div>
                                    <div class="text-muted small">{{ ___('Barcode:') }} {{ $product->barcode ?? '-' }}</div>
                                </td>
                                <td>
                                    @if($product->category)
                                        <span class="badge badge-soft-info badge-pill d-inline-block">{{ $product->category->name }}</span>
                                    @endif
                                    @if($product->brand)
                                        <br><span class="text-muted font-weight-bold small">{{ $product->brand->name }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div><span class="text-muted small">{{ ___('Cost') }}:</span> {{ number_format($product->cost_price, 2) }}</div>
                                    <div class="font-weight-bold"><span class="text-muted small">{{ ___('Selling') }}:</span> {{ number_format($product->selling_price, 2) }}</div>
                                    <div><span class="text-muted small">{{ ___('Wholesale') }}:</span> {{ number_format($product->wholesale_price, 2) }}</div>
                                </td>
                                <td>
                                    <div class="custom-control custom-switch custom-switch-md">
                                        <input type="checkbox" class="custom-control-input status-toggle" 
                                               id="statusSwitch{{ $product->id }}" 
                                               data-id="{{ $product->id }}"
                                               {{ $product->status ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="statusSwitch{{ $product->id }}" title="{{ $product->status ? ___('Active') : ___('Inactive') }}"></label>
                                    </div>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <a href="{{ route('tenant.products.show', $product->id) }}" class="btn btn-circle btn-circle-danger mx-1" title="{{ ___('View Details') }}" style="color: #6c757d!important; border-color: #6c757d!important;">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <button data-id="{{ $product->id }}" class="btn btn-circle btn-circle-info mx-1 btn-edit" title="{{ ___('Edit') }}">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button data-id="{{ $product->id }}" class="btn btn-circle btn-circle-danger mx-1 btn-delete" title="{{ ___('Delete') }}">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">{{ ___('No products found.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($products->hasPages())
            <div class="card-footer bg-white border-top-0 d-flex justify-content-center">
                {{ $products->links('pagination::bootstrap-4') }}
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
                <h5 class="modal-title font-weight-bold" id="modalTitle">{{ ___('Add Product') }}</h5>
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
                                <label for="name_en">{{ ___('Product Name (English)') }} <span class="text-danger">*</span></label>
                                <input type="text" name="name[en]" id="name_en" class="form-control form-control-modern" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group form-group-modern">
                                <label for="name_ar">{{ ___('Product Name (Arabic)') }} <span class="text-danger">*</span></label>
                                <input type="text" name="name[ar]" id="name_ar" class="form-control form-control-modern" dir="rtl" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group form-group-modern">
                            <label for="barcode">{{ ___('Barcode') }}</label>
                            <div class="input-group">
                                <input type="text" name="barcode" id="barcode" class="form-control form-control-modern">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-primary btn-generate-barcode" style="border-radius: 0 50rem 50rem 0; border: 1px solid var(--glass-border);" title="{{ ___('Generate Barcode') }}">
                                        <i class="fas fa-magic"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label for="category_id">{{ ___('Category') }}</label>
                            <select name="category_id" id="category_id" class="form-control form-control-modern select2">
                                <option value="">-- {{ ___('No Category') }} --</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group form-group-modern">
                            <label for="brand_id">{{ ___('Brand') }}</label>
                            <select name="brand_id" id="brand_id" class="form-control form-control-modern select2">
                                <option value="">-- {{ ___('No Brand') }} --</option>
                                @foreach($brands as $brand)
                                    <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label for="status">{{ ___('Status') }} <span class="text-danger">*</span></label>
                            <select name="status" id="status" class="form-control form-control-modern select2" required>
                                <option value="1">{{ ___('Active') }}</option>
                                <option value="0">{{ ___('Inactive') }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 form-group form-group-modern">
                            <label for="cost_price">{{ ___('Cost Price') }} <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" name="cost_price" id="cost_price" class="form-control form-control-modern" value="0.00" required>
                        </div>
                        <div class="col-md-4 form-group form-group-modern">
                            <label for="selling_price">{{ ___('Retail Price') }} <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" name="selling_price" id="selling_price" class="form-control form-control-modern" value="0.00" required>
                        </div>
                        <div class="col-md-4 form-group form-group-modern">
                            <label for="wholesale_price">{{ ___('Wholesale Price') }} <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" name="wholesale_price" id="wholesale_price" class="form-control form-control-modern" value="0.00" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group form-group-modern">
                            <label for="description_en">{{ ___('Description (English)') }}</label>
                            <textarea name="description[en]" id="description_en" rows="3" class="form-control form-control-modern"></textarea>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label for="description_ar">{{ ___('Description (Arabic)') }}</label>
                            <textarea name="description[ar]" id="description_ar" rows="3" class="form-control form-control-modern" dir="rtl"></textarea>
                        </div>
                    </div>

                    <div class="row pt-3 mt-3 border-top" id="initial_stock_row" style="background: rgba(0,0,0,0.02); margin: 0 -1rem; padding: 1rem;">
                        <div class="col-md-6 form-group form-group-modern" id="initial_stock_group">
                            <label for="initial_stock">{{ ___('Opening Stock') }}</label>
                            <input type="number" step="0.01" min="0" name="initial_stock" id="initial_stock" class="form-control form-control-modern" value="0.00">
                        </div>
                        <div class="col-md-6 form-group form-group-modern" id="warehouse_group">
                            <label for="warehouse_id">{{ ___('Warehouse') }}</label>
                            <select name="warehouse_id" id="warehouse_id" class="form-control form-control-modern select2">
                                <option value="">-- {{ ___('Choose Warehouse') }} --</option>
                                @foreach($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                @endforeach
                            </select>
                        </div>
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
        store: "{{ route('tenant.products.store') }}",
        update: "{{ route('tenant.products.update', ':id') }}",
        edit: "{{ route('tenant.products.edit', ':id') }}",
        destroy: "{{ route('tenant.products.destroy', ':id') }}"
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
        
        // Reset Select2 properly
        $('#category_id').val('').trigger('change');
        $('#brand_id').val('').trigger('change');
        
        $('#row_id').val('');
        $('#formErrors').addClass('d-none');
        $('#modalTitle').text("{{ ___('Add Product') }}");
        $('#initial_stock_row').show();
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
            $('#modalTitle').text("{{ ___('Edit Product') }}");
            
            // Populate data
            $('#row_id').val(res.data.id);
            if(res.data.name_translations) {
                $('#name_en').val(res.data.name_translations.en);
                $('#name_ar').val(res.data.name_translations.ar);
            }
            if(res.data.description_translations) {
                $('#description_en').val(res.data.description_translations.en);
                $('#description_ar').val(res.data.description_translations.ar);
            }
            $('#barcode').val(res.data.barcode);
            $('#cost_price').val(res.data.cost_price);
            $('#selling_price').val(res.data.selling_price);
            $('#wholesale_price').val(res.data.wholesale_price);
            $('#status').val(res.data.status).trigger('change');

            // Set Select2 values dynamically
            $('#category_id').val(res.data.category_id).trigger('change');
            $('#brand_id').val(res.data.brand_id).trigger('change');
            
            // Hide initial stock fields on Edit
            $('#initial_stock_row').hide();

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
        let url = "{{ route('tenant.products.toggle-status', ':id') }}".replace(':id', id);
        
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

    // Generate Barcode (Alphanumeric)
    $('.btn-generate-barcode').click(function() {
        let chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        let barcode = '';
        for (let i = 0; i < 10; i++) {
            barcode += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        $('#barcode').val(barcode);
    });
});
</script>
@endpush
