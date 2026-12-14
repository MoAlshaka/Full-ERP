@extends('tenant.layouts.master')

@section('title', ___('Inventory Management'))

@section('page_title', ___('Inventory Management'))
@section('breadcrumb')
    <li class="breadcrumb-item active">{{ ___('Inventory') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        @can('adjust stock')
        <!-- Action Buttons -->
        <div class="d-flex mb-3">
            <button type="button" class="btn btn-success btn-adjust" style="border-radius: 50rem; padding: 0.75rem 1.5rem;">
                <i class="fas fa-plus-minus"></i> {{ ___('Stock Adjustment') }}
            </button>
        </div>
        @endcan

        <!-- Filters -->
        <div class="card card-modern mb-4">
            <div class="card-body">
                <form action="{{ route('tenant.inventory.index') }}" method="GET">
                    <div class="row align-items-end">
                        <div class="col-md-4 form-group-modern">
                            <label>{{ ___('Search Product') }}</label>
                            <input type="text" name="search" class="form-control form-control-modern" placeholder="{{ ___('Name or SKU...') }}" value="{{ request('search') }}">
                        </div>
                        <div class="col-md-4 form-group-modern">
                            <label>{{ ___('Warehouse') }}</label>
                            <select name="warehouse_id" class="form-control form-control-modern select2">
                                <option value="">{{ ___('All Warehouses') }}</option>
                                @foreach($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}" {{ request('warehouse_id') == $warehouse->id ? 'selected' : '' }}>{{ $warehouse->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 mb-1 d-flex">
                            <button type="submit" class="btn btn-modern-primary ml-2">
                                <i class="fas fa-search"></i> {{ ___('Search') }}
                            </button>
                            <a href="{{ route('tenant.inventory.index') }}" class="btn btn-light ml-2" style="border-radius: 50%; width: 44px; height: 44px; display: flex; align-items: center; justify-content: center; border: 1px solid var(--glass-border);" title="{{ ___('Clear Filter') }}">
                                <i class="fas fa-sync-alt text-muted"></i>
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Inventory Table -->
        <div class="card card-modern">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead style="background: rgba(0,0,0,0.02);">
                            <tr>
                                <th class="border-top-0">{{ ___('Product') }}</th>
                                <th class="border-top-0">{{ ___('Warehouse') }}</th>
                                <th class="border-top-0">{{ ___('Quantity') }}</th>
                                <th class="border-top-0">{{ ___('Last Updated') }}</th>
                                <th class="border-top-0 text-right">{{ ___('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($inventories as $inventory)
                            <tr>
                                <td>
                                    <div class="font-weight-bold">{{ $inventory->product->name }}</div>
                                    <div class="text-muted small">SKU: {{ $inventory->product->sku }}</div>
                                </td>
                                <td>
                                    <span class="badge badge-soft-info px-2 py-1">{{ $inventory->warehouse->name }}</span>
                                </td>
                                <td>
                                    <span class="h5 mb-0 font-weight-bold {{ $inventory->quantity > 0 ? 'text-success' : 'text-danger' }}">
                                        {{ number_format($inventory->quantity, 2) }}
                                    </span>
                                </td>
                                <td>{{ $inventory->updated_at->format('Y-m-d H:i') }}</td>
                                <td class="text-right">
                                    <a href="{{ route('tenant.inventory.ledger', $inventory->product_id) }}" class="btn btn-circle btn-circle-danger mx-1" title="{{ ___('View Ledger') }}" style="color: #6c757d!important; border-color: #6c757d!important;">
                                        <i class="fas fa-history"></i>
                                    </a>
                                    <button class="btn btn-circle btn-circle-info btn-adjust-row" 
                                            data-product-id="{{ $inventory->product_id }}"
                                            data-warehouse-id="{{ $inventory->warehouse_id }}"
                                            title="{{ ___('Quick Adjust') }}">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">{{ ___('No inventory records found.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($inventories->hasPages())
            <div class="card-footer bg-white border-top-0 d-flex justify-content-center">
                {{ $inventories->links('pagination::bootstrap-4') }}
            </div>
            @endif
        </div>
    </div>
</div>

<!-- Stock Adjustment Modal -->
<div class="modal fade" id="adjustModal" tabindex="-1" role="dialog" aria-hidden="true" style="backdrop-filter: blur(5px);">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content" style="border-radius: var(--radius-lg); border: 1px solid var(--glass-border); box-shadow: var(--card-shadow);">
            <div class="modal-header border-bottom-0">
                <h5 class="modal-title font-weight-bold">{{ ___('Stock Adjustment') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            
            <form id="adjustForm">
                @csrf
                <div class="modal-body pb-0">
                    <div id="formErrors" class="alert alert-danger d-none" style="border-radius: var(--radius-md)"></div>
                    
                    <div class="row">
                        <div class="col-md-6 form-group form-group-modern">
                            <label for="product_id">{{ ___('Product') }} <span class="text-danger">*</span></label>
                            <select name="product_id" id="product_id" class="form-control form-control-modern select2" required>
                                <option value="">-- {{ ___('Choose Product') }} --</option>
                                @foreach($products as $product)
                                    <option value="{{ $product->id }}">{{ $product->name }} ({{ $product->sku }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label for="warehouse_id">{{ ___('Warehouse') }} <span class="text-danger">*</span></label>
                            <select name="warehouse_id" id="warehouse_id" class="form-control form-control-modern select2" required>
                                <option value="">-- {{ ___('Choose Warehouse') }} --</option>
                                @foreach($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group form-group-modern">
                            <label for="quantity">{{ ___('Adjustment Quantity') }} <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="quantity" id="quantity" class="form-control form-control-modern" required placeholder="Ex: 10 or -5">
                            <small class="text-muted">{{ ___('Positive to add, negative to subtract.') }}</small>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label for="type">{{ ___('Reason Type') }} <span class="text-danger">*</span></label>
                            <select name="type" id="type" class="form-control form-control-modern select2" required>
                                <option value="adjustment">{{ ___('Manual Adjustment') }}</option>
                                <option value="opening">{{ ___('Opening Stock') }}</option>
                                <option value="damage">{{ ___('Damage / Breakage') }}</option>
                                <option value="lost">{{ ___('Lost / Theft') }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group form-group-modern">
                        <label for="notes">{{ ___('Notes') }}</label>
                        <textarea name="notes" id="notes" rows="2" class="form-control form-control-modern" placeholder="{{ ___('Optional notes...') }}"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top-0 justify-content-start">
                    <button type="submit" class="btn btn-modern-primary" id="btnSave">{{ ___('Process Adjustment') }}</button>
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
    $.ajaxSetup({
        headers: {'X-CSRF-TOKEN': '{{ csrf_token() }}'}
    });

    $('.btn-adjust').click(function() {
        $('#adjustForm')[0].reset();
        $('#product_id').val('').trigger('change');
        $('#warehouse_id').val('').trigger('change');
        $('#type').val('adjustment').trigger('change');
        $('#adjustModal').modal('show');
    });

    $('.btn-adjust-row').click(function() {
        let pid = $(this).data('product-id');
        let wid = $(this).data('warehouse-id');
        $('#adjustForm')[0].reset();
        $('#product_id').val(pid).trigger('change');
        $('#warehouse_id').val(wid).trigger('change');
        $('#adjustModal').modal('show');
    });

    $('#adjustForm').on('submit', function(e) {
        e.preventDefault();
        let btn = $('#btnSave');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> {{ ___('Processing...') }}');
        $('#formErrors').addClass('d-none').html('');

        $.ajax({
            url: "{{ route('tenant.inventory.adjust') }}",
            type: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                $('#adjustModal').modal('hide');
                toastr.success(response.message);
                setTimeout(() => location.reload(), 1000);
            },
            error: function(xhr) {
                btn.prop('disabled', false).text("{{ ___('Process Adjustment') }}");
                if(xhr.status === 422) {
                    let data = xhr.responseJSON || {};
                    let html = '<ul class="mb-0">';
                    if (data.errors) {
                        $.each(data.errors, function(key, val) {
                            html += '<li>' + val[0] + '</li>';
                        });
                    } else if (data.message) {
                        html += '<li>' + data.message + '</li>';
                    }
                    html += '</ul>';
                    $('#formErrors').removeClass('d-none').html(html);
                    if (data.message) {
                        toastr.error(data.message);
                    }
                } else {
                    toastr.error("{{ ___('System error.') }}");
                }
            }
        });
    });
});
</script>
@endpush
