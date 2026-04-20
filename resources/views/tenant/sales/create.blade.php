@extends('tenant.layouts.master')

@section('title', ___('Create Sales Invoice'))

@section('page_title', ___('Create Sales Invoice'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.sales.index') }}">{{ ___('Sales') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Create') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <form id="salesForm">
            @csrf
            <div class="row">
                <!-- Left Column: Header & Items -->
                <div class="col-md-9">
                    <div class="card card-modern">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4 form-group form-group-modern">
                                    <label>{{ ___('Customer') }} <span class="text-danger">*</span></label>
                                    <select name="customer_id" class="form-control form-control-modern select2" required>
                                        <option value="">-- {{ ___('Choose Customer') }} --</option>
                                        @foreach($customers as $customer)
                                            <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4 form-group form-group-modern">
                                    <label>{{ ___('Warehouse (Source)') }} <span class="text-danger">*</span></label>
                                    <select name="warehouse_id" class="form-control form-control-modern select2" required>
                                        <option value="">-- {{ ___('Choose Warehouse') }} --</option>
                                        @foreach($warehouses as $warehouse)
                                            <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4 form-group form-group-modern">
                                    <label>{{ ___('Date') }} <span class="text-danger">*</span></label>
                                    <input type="date" name="date" class="form-control form-control-modern" value="{{ date('Y-m-d') }}" required>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-md-4 form-group form-group-modern">
                                    <label>{{ ___('Invoice #') }}</label>
                                    <input type="text" name="invoice_no" class="form-control form-control-modern" placeholder="Ex: SAL-12345">
                                </div>
                                <div class="col-md-4 form-group form-group-modern">
                                    <label>{{ ___('Payment Method') }}</label>
                                    <select name="payment_method" class="form-control form-control-modern select2">
                                        <option value="cash">{{ ___('Cash (Instant)') }}</option>
                                        <option value="credit">{{ ___('Credit (Deferred)') }}</option>
                                    </select>
                                </div>
                                <div class="col-md-4 form-group form-group-modern">
                                    <label>{{ ___('Pricing Category') }}</label>
                                    <select id="price_category" class="form-control form-control-modern select2">
                                        <option value="retail">{{ ___('Retail Price') }}</option>
                                        <option value="wholesale">{{ ___('Wholesale Price') }}</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card card-modern mt-4">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h5 class="card-title font-weight-bold mb-0">{{ ___('Products') }}</h5>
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
                                            <th style="width: 120px;">{{ ___('Qty') }}</th>
                                            <th style="width: 150px;">{{ ___('Price') }}</th>
                                            <th style="width: 150px;">{{ ___('Subtotal') }}</th>
                                            <th style="width: 50px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr class="item-row">
                                            <td>
                                                <select name="items[0][product_id]" class="form-control form-control-modern select2 product-select" required>
                                                    <option value="">-- {{ ___('Choose Product') }} --</option>
                                                    @foreach($products as $product)
                                                        <option value="{{ $product->id }}" 
                                                                data-retail="{{ $product->selling_price }}" 
                                                                data-wholesale="{{ $product->wholesale_price }}">
                                                            {{ $product->name }}
                                                        </option>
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
                                                <input type="text" class="form-control form-control-modern subtotal-display" value="0.00" readonly tabindex="-1" style="background: rgba(0,0,0,0.02)">
                                            </td>
                                            <td class="text-center align-middle">
                                                <button type="button" class="btn btn-link text-danger p-0 btn-remove-row" style="display:none;"><i class="fas fa-trash"></i></button>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Summary -->
                <div class="col-md-3">
                    <div class="card card-modern sticky-top" style="top: 20px;">
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">{{ ___('Subtotal') }}</span>
                                <span id="summary-subtotal">0.00</span>
                            </div>
                            <div class="form-group form-group-modern mb-2">
                                <label>{{ ___('Discount') }}</label>
                                <input type="number" step="0.01" name="discount_amount" id="discount_amount" class="form-control form-control-modern" value="0.00">
                            </div>
                            <div class="form-group form-group-modern mb-2">
                                <label>{{ ___('Tax') }}</label>
                                <input type="number" step="0.01" name="tax_amount" id="tax_amount" class="form-control form-control-modern" value="0.00">
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between mb-3 text-primary h4 font-weight-bold">
                                <span>{{ ___('Total') }}</span>
                                <span id="summary-total">0.00</span>
                            </div>
                            <div class="form-group form-group-modern mb-3">
                                <label>{{ ___('Paid Amount') }}</label>
                                <input type="number" step="0.01" name="paid_amount" id="paid_amount" class="form-control form-control-modern" value="0.00">
                            </div>
                            <div class="d-flex justify-content-between mb-4 text-danger font-weight-bold">
                                <span>{{ ___('Due') }}</span>
                                <span id="summary-due">0.00</span>
                            </div>

                            <button type="submit" value="draft" class="btn btn-light btn-block mb-2 font-weight-bold" style="border: 1px solid var(--glass-border);">
                                <i class="fas fa-save mr-1"></i> {{ ___('Draft') }}
                            </button>
                            <button type="submit" value="complete" class="btn btn-success btn-block font-weight-bold">
                                <i class="fas fa-check-circle mr-1"></i> {{ ___('Complete') }}
                            </button>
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
    let itemIndex = 1;

    // Row Logic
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

    // Pricing & Calculations
    $(document).on('change', '.product-select, #price_category', function() {
        let category = $('#price_category').val();
        
        if($(this).attr('id') === 'price_category') {
            $('.item-row').each(function() {
                updateRowPrice($(this), category);
            });
        } else {
            updateRowPrice($(this).closest('tr'), category);
        }
    });

    function updateRowPrice(row, category) {
        let option = row.find('.product-select :selected');
        let price = category === 'retail' ? option.data('retail') : option.data('wholesale');
        if(price !== undefined) {
            row.find('.price-input').val(price);
            calculateRowSubtotal(row);
        }
    }

    $(document).on('input', '.qty-input, .price-input, #discount_amount, #tax_amount, #paid_amount', function() {
        if($(this).hasClass('qty-input') || $(this).hasClass('price-input')) {
            calculateRowSubtotal($(this).closest('tr'));
        }
        calculateGrandTotal();
    });

    function calculateRowSubtotal(row) {
        let q = parseFloat(row.find('.qty-input').val()) || 0;
        let p = parseFloat(row.find('.price-input').val()) || 0;
        row.find('.subtotal-display').val((q*p).toFixed(2));
        calculateGrandTotal();
    }

    function calculateGrandTotal() {
        let sub = 0;
        $('.subtotal-display').each(function() { sub += parseFloat($(this).val()) || 0; });
        let disc = parseFloat($('#discount_amount').val()) || 0;
        let tax = parseFloat($('#tax_amount').val()) || 0;
        let total = (sub - disc) + tax;
        let paid = parseFloat($('#paid_amount').val()) || 0;
        
        $('#summary-subtotal').text(sub.toFixed(2));
        $('#summary-total').text(total.toFixed(2));
        $('#summary-due').text(Math.max(0, total - paid).toFixed(2));
    }

    // Submit
    let action = 'draft';
    $('button[type="submit"]').click(function() { action = $(this).val(); });

    $('#salesForm').on('submit', function(e) {
        e.preventDefault();
        let btn = $(`button[value="${action}"]`);
        let oldHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

        $.ajax({
            url: "{{ route('tenant.sales.store') }}",
            type: 'POST',
            data: $(this).serialize() + '&action=' + action,
            success: function(res) {
                toastr.success(res.message);
                setTimeout(() => window.location.href = res.redirect, 1000);
            },
            error: function(xhr) {
                btn.prop('disabled', false).html(oldHtml);
                toastr.error(xhr.responseJSON?.message || "{{ ___('Error occurred.') }}");
            }
        });
    });
});
</script>
@endpush
