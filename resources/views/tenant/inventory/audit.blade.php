@extends('tenant.layouts.master')

@section('title', ___('Inventory Audit'))

@section('page_title', ___('Physical Stock Audit (تسوية الجرد)'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('Inventory') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Audit') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <!-- Step 1: Select Warehouse -->
        <div class="card card-modern mb-4">
            <div class="card-body">
                <form action="{{ route('tenant.inventory.audit') }}" method="GET" id="warehouse-form">
                    <div class="row align-items-end">
                        <div class="col-md-4">
                            <div class="form-group mb-0">
                                <label>{{ ___('Select Warehouse to Audit') }}</label>
                                <select name="warehouse_id" class="form-control select2" onchange="this.form.submit()">
                                    <option value="">-- {{ ___('Choose Warehouse') }} --</option>
                                    @foreach($warehouses as $w)
                                        <option value="{{ $w->id }}" {{ $selectedWarehouse == $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        @if($selectedWarehouse)
        <!-- Step 2: Input Physical Counts -->
        <form action="{{ route('tenant.inventory.audit.store') }}" method="POST">
            @csrf
            <input type="hidden" name="warehouse_id" value="{{ $selectedWarehouse }}">
            
            <div class="card card-modern shadow-lg border-0" style="border-radius: var(--radius-lg);">
                <div class="card-header bg-dark text-white border-0" style="border-top-left-radius: var(--radius-lg); border-top-right-radius: var(--radius-lg);">
                    <h3 class="card-title font-weight-bold">{{ ___('Stock Reconciliation') }}</h3>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>{{ ___('Product') }}</th>
                                    <th>{{ ___('SKU') }}</th>
                                    <th class="text-center">{{ ___('System Stock') }}</th>
                                    <th width="200">{{ ___('Physical Count') }}</th>
                                    <th class="text-center">{{ ___('Difference') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($inventories as $index => $inv)
                                <tr>
                                    <td class="font-weight-bold">{{ $inv->product->name }}</td>
                                    <td class="text-muted small">{{ $inv->product->sku }}</td>
                                    <td class="text-center">
                                        <span class="badge badge-light px-3 py-1 system-qty" data-qty="{{ $inv->quantity }}">
                                            {{ number_format($inv->quantity, 2) }}
                                        </span>
                                    </td>
                                    <td>
                                        <input type="hidden" name="audit[{{ $index }}][product_id]" value="{{ $inv->product_id }}">
                                        <input type="number" step="0.01" name="audit[{{ $index }}][physical_qty]" 
                                               class="form-control form-control-modern physical-input" 
                                               value="{{ $inv->quantity }}"
                                               style="width: 150px"
                                               @cannot('audit stock') readonly @endcannot>
                                    </td>
                                    <td class="text-center">
                                        <span class="diff-badge badge badge-soft-success px-3 py-1">0.00</span>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">{{ ___('No stock found in this warehouse.') }}</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-white border-0 p-4 sticky-bottom shadow-lg">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="text-muted small">
                            <i class="fas fa-info-circle mr-1"></i> {{ ___('System will automatically create adjustment movements for any differences found.') }}
                        </div>
                        @can('audit stock')
                        <button type="submit" class="btn btn-dark shadow-lg px-5 py-2 font-weight-bold">
                            <i class="fas fa-save mr-1"></i> {{ ___('Process Reconciliation') }}
                        </button>
                        @endcan
                    </div>
                </div>
            </div>
        </form>
        @else
        <div class="alert alert-soft-info text-center py-5">
            <i class="fas fa-warehouse mb-3" style="font-size: 3rem; opacity: 0.2;"></i>
            <h4>{{ ___('Please select a warehouse to start the audit process') }}</h4>
        </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    $(document).on('input', '.physical-input', function() {
        let row = $(this).closest('tr');
        let systemQty = parseFloat(row.find('.system-qty').data('qty'));
        let physicalQty = parseFloat($(this).val()) || 0;
        let diff = physicalQty - systemQty;
        
        let diffBadge = row.find('.diff-badge');
        diffBadge.text(diff.toFixed(2));
        
        if (diff > 0) {
            diffBadge.removeClass('badge-soft-success badge-soft-danger').addClass('badge-soft-primary');
        } else if (diff < 0) {
            diffBadge.removeClass('badge-soft-success badge-soft-primary').addClass('badge-soft-danger');
        } else {
            diffBadge.removeClass('badge-soft-primary badge-soft-danger').addClass('badge-soft-success');
        }
    });
});
</script>
@endpush
