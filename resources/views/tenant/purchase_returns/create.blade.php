@extends('tenant.layouts.master')

@section('title', ___('Create Purchase Return'))

@section('page_title', ___('Create Purchase Return'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.purchase-returns.index') }}">{{ ___('Returns') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Create') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <form id="returnForm">
            @csrf
            <div class="row">
                <!-- Header Info -->
                <div class="col-md-9">
                    <div class="card card-modern">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4 form-group form-group-modern">
                                    <label>{{ ___('Supplier') }} <span class="text-danger">*</span></label>
                                    <select name="supplier_id" class="form-control form-control-modern select2" required>
                                        <option value="">-- {{ ___('Choose Supplier') }} --</option>
                                        @foreach($suppliers as $supplier)
                                            <option value="{{ $supplier->id }}" {{ ($original_invoice && $original_invoice->supplier_id == $supplier->id) ? 'selected' : '' }}>
                                                {{ $supplier->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4 form-group form-group-modern">
                                    <label>{{ ___('Warehouse (Target)') }} <span class="text-danger">*</span></label>
                                    <select name="warehouse_id" class="form-control form-control-modern select2" required>
                                        <option value="">-- {{ ___('Choose Warehouse') }} --</option>
                                        @foreach($warehouses as $warehouse)
                                            <option value="{{ $warehouse->id }}" {{ ($original_invoice && $original_invoice->warehouse_id == $warehouse->id) ? 'selected' : '' }}>
                                                {{ $warehouse->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4 form-group form-group-modern">
                                    <label>{{ ___('Date') }} <span class="text-danger">*</span></label>
                                    <input type="date" name="date" class="form-control form-control-modern" value="{{ date('Y-m-d') }}" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card card-modern mt-4">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h5 class="card-title font-weight-bold mb-0">{{ ___('Returned Products') }}</h5>
                            <button type="button" class="btn btn-outline-info btn-sm" id="btnAddRow" style="border-radius: 50rem;">
                                <i class="fas fa-plus mr-1"></i> {{ ___('Add Item') }}
                            </button>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-bordered mb-0" id="itemsTable">
                                    <thead class="bg-light">
                                        <tr>
                                            <th style="min-width: 300px;">{{ ___('Product') }}</th>
                                            <th style="width: 120px;">{{ ___('Return Qty') }}</th>
                                            <th style="width: 150px;">{{ ___('Cost Price') }}</th>
                                            <th style="width: 150px;">{{ ___('Subtotal') }}</th>
                                            <th style="width: 50px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @if($original_invoice)
                                            @foreach($original_invoice->items as $index => $i)
                                            <tr class="item-row">
                                                <td>
                                                    <select name="items[{{ $index }}][product_id]" class="form-control form-control-modern select2 product-select" required>
                                                        @foreach($products as $product)
                                                            <option value="{{ $product->id }}" 
                                                                    {{ $i->product_id == $product->id ? 'selected' : '' }}
                                                                    data-price="{{ $i->cost_price }}">
                                                                {{ $product->name }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                                <td>
                                                    <input type="number" step="0.01" name="items[{{ $index }}][quantity]" class="form-control form-control-modern qty-input" value="{{ $i->quantity }}" required>
                                                </td>
                                                <td>
                                                    <input type="number" step="0.01" name="items[{{ $index }}][unit_price]" class="form-control form-control-modern price-input" value="{{ $i->cost_price ?? $i->unit_price }}" required>
                                                </td>
                                                <td>
                                                    <input type="text" class="form-control form-control-modern subtotal-display" value="{{ number_format($i->quantity * ($i->cost_price ?? $i->unit_price), 2, '.', '') }}" readonly tabindex="-1">
                                                </td>
                                                <td class="text-center align-middle">
                                                    <button type="button" class="btn btn-link text-danger p-0 btn-remove-row"><i class="fas fa-trash"></i></button>
                                                </td>
                                            </tr>
                                            @endforeach
                                        @else
                                        <tr class="item-row">
                                            <td>
                                                <select name="items[0][product_id]" class="form-control form-control-modern select2 product-select" required>
                                                    <option value="">-- {{ ___('Choose Product') }} --</option>
                                                    @foreach($products as $product)
                                                        <option value="{{ $product->id }}" data-price="{{ $product->cost_price }}">{{ $product->name }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td>
                                                <input type="number" step="0.01" name="items[0][quantity]" class="form-control form-control-modern qty-input" value="1" required>
                                            </td>
                                            <td>
                                                <input type="number" step="0.01" name="items[0][unit_price]" class="form-control form-control-modern price-input" value="0.00" required>
                                            </td>
                                            <td>
                                                <input type="text" class="form-control form-control-modern subtotal-display" value="0.00" readonly tabindex="-1">
                                            </td>
                                            <td class="text-center align-middle">
                                                <button type="button" class="btn btn-link text-danger p-0 btn-remove-row" style="display:none;"><i class="fas fa-trash"></i></button>
                                            </td>
                                        </tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Summary -->
                <div class="col-md-3">
                    <div class="card card-modern sticky-top" style="top: 20px;">
                        <div class="card-body">
                            <input type="hidden" name="original_invoice_id" value="{{ $original_invoice ? $original_invoice->id : '' }}">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">{{ ___('Subtotal') }}</span>
                                <span id="summary-subtotal">0.00</span>
                            </div>
                            <div class="form-group form-group-modern mb-2">
                                <label>{{ ___('Adjustment Discount') }}</label>
                                <input type="number" step="0.01" name="discount_amount" id="discount_amount" class="form-control form-control-modern" value="0.00">
                            </div>
                            <div class="form-group form-group-modern mb-2">
                                <label>{{ ___('Tax Refund') }}</label>
                                <input type="number" step="0.01" name="tax_amount" id="tax_amount" class="form-control form-control-modern" value="0.00">
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between mb-4 text-warning h4 font-weight-bold">
                                <span>{{ ___('Total Refund') }}</span>
                                <span id="summary-total">0.00</span>
                            </div>

                            <button type="submit" class="btn btn-warning btn-block font-weight-bold text-white shadow-sm">
                                <i class="fas fa-check-circle mr-1"></i> {{ ___('Process Return') }}
                            </button>
                            <a href="{{ route('tenant.purchase-returns.index') }}" class="btn btn-link btn-block text-muted small">{{ ___('Cancel') }}</a>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    let itemIndex = {{ $original_invoice ? $original_invoice->items->count() : 1 }};

    // Auto-calculate on load
    calculateGrandTotal();

    $('#btnAddRow').click(function() {
        let newRow = $('.item-row:first').clone();
        newRow.find('select').attr('name', `items[${itemIndex}][product_id]`).val('').trigger('change');
        newRow.find('.qty-input').attr('name', `items[${itemIndex}][quantity]`).val(1);
        newRow.find('.price-input').attr('name', `items[${itemIndex}][unit_price]`).val(0.00);
        newRow.find('.subtotal-display').val(0.00);
        newRow.find('.btn-remove-row').show();
        
        newRow.find('.select2-container').remove();
        $('#itemsTable tbody').append(newRow);
        newRow.find('.select2').select2({ theme: 'bootstrap4', width: '100%' });
        itemIndex++;
    });

    $(document).on('click', '.btn-remove-row', function() {
        $(this).closest('tr').remove();
        calculateGrandTotal();
    });

    $(document).on('change', '.product-select', function() {
        let row = $(this).closest('tr');
        let price = $(this).find(':selected').data('price');
        if(price !== undefined) {
            row.find('.price-input').val(price);
            calculateRowSubtotal(row);
        }
    });

    $(document).on('input', '.qty-input, .price-input, #discount_amount, #tax_amount', function() {
        if($(this).hasClass('qty-input') || $(this).hasClass('price-input')) {
            calculateRowSubtotal($(this).closest('tr'));
        }
        calculateGrandTotal();
    });

    function calculateRowSubtotal(row) {
        let q = parseFloat(row.find('.qty-input').val()) || 0;
        let p = parseFloat(row.find('.price-input').val()) || 0;
        row.find('.subtotal-display').val((q*p).toFixed(2));
    }

    function calculateGrandTotal() {
        let sub = 0;
        $('.subtotal-display').each(function() { sub += parseFloat($(this).val()) || 0; });
        let disc = parseFloat($('#discount_amount').val()) || 0;
        let tax = parseFloat($('#tax_amount').val()) || 0;
        let total = (sub - disc) + tax;
        
        $('#summary-subtotal').text(sub.toFixed(2));
        $('#summary-total').text(total.toFixed(2));
    }

    $('#returnForm').on('submit', function(e) {
        e.preventDefault();
        let btn = $(this).find('button[type="submit"]');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

        $.ajax({
            url: "{{ route('tenant.purchase-returns.store') }}",
            type: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                toastr.success(res.message);
                setTimeout(() => window.location.href = res.redirect, 1000);
            },
            error: function(xhr) {
                btn.prop('disabled', false).html('<i class="fas fa-check-circle mr-1"></i> {{ ___('Process Return') }}');
                toastr.error(xhr.responseJSON?.message || "{{ ___('Error occurred.') }}");
            }
        });
    });
});
</script>
@endpush
