@extends('tenant.layouts.master')

@section('title', ___('Create Purchase Invoice'))

@section('page_title', ___('Create Purchase Invoice'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.purchases.index') }}">{{ ___('Purchases') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Create') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <form id="purchaseForm">
            @csrf
            @if(isset($purchaseOrder))
                <input type="hidden" name="po_id" value="{{ $purchaseOrder->id }}">
                <div class="alert alert-info shadow-sm mb-4 border-0" style="border-radius: 12px;">
                    <i class="fas fa-info-circle mr-2"></i> {{ ___('This invoice is pre-filled from Purchase Order:') }} <strong>{{ $purchaseOrder->reference_no }}</strong>
                </div>
            @endif
            <div class="row">
                <!-- Left Column: Header Info -->
                <div class="col-md-8">
                    <div class="card card-modern">
                        <div class="card-header bg-white">
                            <h5 class="card-title font-weight-bold mb-0">{{ ___('Invoice Details') }}</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 form-group form-group-modern">
                                    <label>{{ ___('Supplier') }} <span class="text-danger">*</span></label>
                                    <select name="supplier_id" class="form-control form-control-modern select2" required>
                                        <option value="">-- {{ ___('Choose Supplier') }} --</option>
                                        @foreach($suppliers as $supplier)
                                            <option value="{{ $supplier->id }}" {{ (isset($purchaseOrder) && $purchaseOrder->supplier_id == $supplier->id) ? 'selected' : '' }}>{{ $supplier->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6 form-group form-group-modern">
                                    <label>{{ ___('Warehouse (Stock Target)') }} <span class="text-danger">*</span></label>
                                    <select name="warehouse_id" class="form-control form-control-modern select2" required>
                                        <option value="">-- {{ ___('Choose Warehouse') }} --</option>
                                        @foreach($warehouses as $warehouse)
                                            <option value="{{ $warehouse->id }}" {{ (isset($purchaseOrder) && $purchaseOrder->warehouse_id == $warehouse->id) ? 'selected' : '' }}>{{ $warehouse->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-md-4 form-group form-group-modern">
                                    <label>{{ ___('Date') }} <span class="text-danger">*</span></label>
                                    <input type="date" name="date" class="form-control form-control-modern" value="{{ date('Y-m-d') }}" required>
                                </div>
                                <div class="col-md-4 form-group form-group-modern">
                                    <label>{{ ___('Supplier Reference (Optional)') }}</label>
                                    <input type="text" name="external_reference" class="form-control form-control-modern" placeholder="{{ ___('Vendor Invoice # (Auto PUR- generated)') }}">
                                </div>
                                <div class="col-md-4 form-group form-group-modern">
                                    <label>{{ ___('Payment Method') }}</label>
                                    <select name="payment_method" class="form-control form-control-modern select2">
                                        <option value="cash">{{ ___('Cash (Instant)') }}</option>
                                        <option value="credit">{{ ___('Credit (Deferred)') }}</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Items Table -->
                    <div class="card card-modern mt-4">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h5 class="card-title font-weight-bold mb-0">{{ ___('Products & Lines') }}</h5>
                            <button type="button" class="btn btn-outline-info btn-sm" id="btnAddRow" style="border-radius: 50rem;">
                                <i class="fas fa-plus mr-1"></i> {{ ___('Add Row') }}
                            </button>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-bordered mb-0" id="itemsTable">
                                    <thead class="bg-light">
                                        <tr>
                                            <th style="min-width: 300px;">{{ ___('Product') }}</th>
                                            <th style="width: 150px;">{{ ___('Unit') }}</th>
                                            <th style="width: 100px;">{{ ___('Quantity') }}</th>
                                            <th style="width: 130px;">{{ ___('Cost Price') }}</th>
                                            <th style="width: 130px;">{{ ___('Subtotal') }}</th>
                                            <th style="width: 50px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @if(isset($purchaseOrder))
                                            @foreach($purchaseOrder->items as $index => $poItem)
                                            <tr class="item-row">
                                                <td>
                                                    <select name="items[{{ $index }}][product_id]" class="form-control form-control-modern select2 product-select" required>
                                                        <option value="">-- {{ ___('Choose Product') }} --</option>
                                                        @foreach($products as $product)
                                                            <option value="{{ $product->id }}" data-cost="{{ $product->cost_price }}" data-unit-id="{{ $product->unit_id }}" {{ $poItem->product_id == $product->id ? 'selected' : '' }}>{{ $product->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                                <td>
                                                    <select name="items[{{ $index }}][unit_id]" class="form-control form-control-modern unit-select">
                                                        <option value="{{ $poItem->unit_id }}" selected>{{ $poItem->unit->short_name ?? '' }}</option>
                                                    </select>
                                                </td>
                                                <td>
                                                    <input type="number" step="0.01" name="items[{{ $index }}][quantity]" class="form-control form-control-modern qty-input" value="{{ $poItem->quantity }}" required>
                                                </td>
                                                <td>
                                                    <input type="number" step="0.01" name="items[{{ $index }}][cost_price]" class="form-control form-control-modern cost-input" value="{{ $poItem->cost_price }}" required>
                                                </td>
                                                <td>
                                                    <input type="text" class="form-control form-control-modern subtotal-display" value="{{ number_format($poItem->subtotal, 2, '.', '') }}" readonly tabindex="-1" style="background: rgba(0,0,0,0.02)">
                                                </td>
                                                <td class="text-center align-middle">
                                                    <button type="button" class="btn btn-link text-danger p-0 btn-remove-row" {{ $loop->first && count($purchaseOrder->items) == 1 ? 'style=display:none;' : '' }}><i class="fas fa-trash"></i></button>
                                                </td>
                                            </tr>
                                            @endforeach
                                        @else
                                        <tr class="item-row">
                                            <td>
                                                <select name="items[0][product_id]" class="form-control form-control-modern select2 product-select" required>
                                                    <option value="">-- {{ ___('Choose Product') }} --</option>
                                                    @foreach($products as $product)
                                                        <option value="{{ $product->id }}" data-cost="{{ $product->cost_price }}" data-unit-id="{{ $product->unit_id }}">{{ $product->name }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td>
                                                <select name="items[0][unit_id]" class="form-control form-control-modern unit-select">
                                                    <option value="">-- {{ ___('Select') }} --</option>
                                                </select>
                                            </td>
                                            <td>
                                                <input type="number" step="0.01" name="items[0][quantity]" class="form-control form-control-modern qty-input" value="1" required>
                                            </td>
                                            <td>
                                                <input type="number" step="0.01" name="items[0][cost_price]" class="form-control form-control-modern cost-input" value="0.00" required>
                                            </td>
                                            <td>
                                                <input type="text" class="form-control form-control-modern subtotal-display" value="0.00" readonly tabindex="-1" style="background: rgba(0,0,0,0.02)">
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

                <!-- Right Column: Summary & Actions -->
                <div class="col-md-4">
                    <div class="card card-modern sticky-top" style="top: 20px;">
                        <div class="card-header bg-white">
                            <h5 class="card-title font-weight-bold mb-0">{{ ___('Full Summary') }}</h5>
                        </div>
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
                                <label>{{ ___('Tax Amount') }}</label>
                                <input type="number" step="0.01" name="tax_amount" id="tax_amount" class="form-control form-control-modern" value="0.00">
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between mb-3">
                                <h4 class="font-weight-bold">{{ ___('Total') }}</h4>
                                <h4 class="font-weight-bold text-primary" id="summary-total">0.00</h4>
                            </div>
                            <div class="form-group form-group-modern mb-3" id="paid-field">
                                <label>{{ ___('Paid Amount') }}</label>
                                <input type="number" step="0.01" name="paid_amount" id="paid_amount" class="form-control form-control-modern" value="0.00">
                            </div>
                            <div class="d-flex justify-content-between mb-4">
                                <span class="text-danger font-weight-bold">{{ ___('Due Amount') }}</span>
                                <span class="text-danger font-weight-bold" id="summary-due">0.00</span>
                            </div>

                            <div class="form-group form-group-modern mb-4">
                                <label>{{ ___('Internal Notes') }}</label>
                                <textarea name="notes" rows="2" class="form-control form-control-modern"></textarea>
                            </div>

                            <button type="submit" name="action" value="draft" class="btn btn-light btn-block mb-2 font-weight-bold" style="border: 1px solid var(--glass-border);">
                                <i class="fas fa-save mr-1"></i> {{ ___('Save as Draft') }}
                            </button>
                            <button type="submit" name="action" value="complete" class="btn btn-success btn-block font-weight-bold">
                                <i class="fas fa-check-circle mr-1"></i> {{ ___('Complete & Add Stock') }}
                            </button>
                            <a href="{{ route('tenant.purchases.index') }}" class="btn btn-link btn-block text-muted small mt-2">{{ ___('Cancel') }}</a>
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
    const allUnits = @json($units);
    let itemIndex = {{ isset($purchaseOrder) ? count($purchaseOrder->items) : 1 }};

    @if(isset($purchaseOrder))
        setTimeout(() => {
            $('.product-select').each(function() {
                // Initialize units for pre-filled products without triggering full re-calc if possible, 
                // but re-triggering is safer for correct units dropdown
                $(this).trigger('change');
            });
            calculateGrandTotal();
        }, 500);
    @endif

    $.ajaxSetup({
        headers: {'X-CSRF-TOKEN': '{{ csrf_token() }}'}
    });

    // Dynamic Row Logic
    $('#btnAddRow').click(function() {
        let newRow = $('.item-row:first').clone();
        newRow.find('select.product-select').attr('name', `items[itemIndex][product_id]`).val('').trigger('change');
        newRow.find('select.unit-select').attr('name', `items[itemIndex][unit_id]`).empty().append('<option value="">-- {{ ___('Select') }} --</option>');
        newRow.find('.qty-input').attr('name', `items[itemIndex][quantity]`).val(1);
        newRow.find('.cost-input').attr('name', `items[itemIndex][cost_price]`).val(0.00);
        newRow.find('.subtotal-display').val(0.00);
        newRow.find('.btn-remove-row').show();
        
        newRow.find('.select2-container').remove();
        
        // Correcting index in name attribute
        let rowHtml = newRow[0].outerHTML.replace(/items\[0\]/g, `items[${itemIndex}]`);
        $('#itemsTable tbody').append(rowHtml);
        
        let appendedRow = $('#itemsTable tbody tr:last');
        appendedRow.find('.select2').select2({ theme: 'bootstrap4', width: '100%' });
        itemIndex++;
    });

    $(document).on('click', '.btn-remove-row', function() {
        $(this).closest('tr').remove();
        calculateGrandTotal();
    });

    // Calculations
    $(document).on('change', '.product-select', function() {
        let row = $(this).closest('tr');
        let baseUnitId = $(this).find(':selected').data('unit-id');
        let unitSelect = row.find('.unit-select');
        unitSelect.empty();
        
        if (baseUnitId) {
            let relatedUnits = allUnits.filter(u => u.id == baseUnitId || u.base_unit_id == baseUnitId);
            relatedUnits.forEach(u => {
                unitSelect.append(`<option value="${u.id}" data-operator="${u.operator}" data-value="${u.operator_value}" ${u.id == baseUnitId ? 'selected' : ''}>${u.short_name}</option>`);
            });
        } else {
            unitSelect.append('<option value="">--</option>');
        }

        updateRowPrice(row);
    });

    $(document).on('change', '.unit-select', function() {
        updateRowPrice($(this).closest('tr'));
    });

    function updateRowPrice(row) {
        let productOption = row.find('.product-select :selected');
        let baseCost = parseFloat(productOption.data('cost')) || 0;
        
        if(baseCost !== undefined) {
            let unitOption = row.find('.unit-select :selected');
            let finalCost = baseCost;
            
            if (unitOption.val()) {
                let operator = unitOption.data('operator');
                let value = parseFloat(unitOption.data('value')) || 1;
                
                if (operator == '*') {
                    finalCost = baseCost * value;
                } else if (operator == '/') {
                    finalCost = baseCost / value;
                }
            }
            
            row.find('.cost-input').val(parseFloat(finalCost).toFixed(2));
            calculateRowSubtotal(row);
        }
    }

    $(document).on('input', '.qty-input, .cost-input, #discount_amount, #tax_amount, #paid_amount', function() {
        if($(this).hasClass('qty-input') || $(this).hasClass('cost-input')) {
            calculateRowSubtotal($(this).closest('tr'));
        }
        calculateGrandTotal();
    });

    function calculateRowSubtotal(row) {
        let qty = parseFloat(row.find('.qty-input').val()) || 0;
        let cost = parseFloat(row.find('.cost-input').val()) || 0;
        let sub = qty * cost;
        row.find('.subtotal-display').val(sub.toFixed(2));
        calculateGrandTotal();
    }

    function calculateGrandTotal() {
        let subtotal = 0;
        $('.subtotal-display').each(function() {
            subtotal += parseFloat($(this).val()) || 0;
        });

        let discount = parseFloat($('#discount_amount').val()) || 0;
        let tax = parseFloat($('#tax_amount').val()) || 0;
        let total = (subtotal - discount) + tax;
        let paid = parseFloat($('#paid_amount').val()) || 0;
        let due = Math.max(0, total - paid);

        $('#summary-subtotal').text(subtotal.toFixed(2));
        $('#summary-total').text(total.toFixed(2));
        $('#summary-due').text(due.toFixed(2));
    }

    // Submit Logic (Multi-button handling)
    let submitAction = 'draft';
    $('button[type="submit"]').click(function() {
        submitAction = $(this).val();
    });

    $('#purchaseForm').on('submit', function(e) {
        e.preventDefault();
        let formData = $(this).serialize() + '&action=' + submitAction;
        
        let btn = $(`button[value="${submitAction}"]`);
        let oldHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> {{ ___('Processing...') }}');

        $.ajax({
            url: "{{ route('tenant.purchases.store') }}",
            type: 'POST',
            data: formData,
            success: function(response) {
                toastr.success(response.message);
                setTimeout(() => window.location.href = response.redirect, 1000);
            },
            error: function(xhr) {
                btn.prop('disabled', false).html(oldHtml);
                if(xhr.status === 422) {
                    let errors = Object.values(xhr.responseJSON.errors).flat();
                    toastr.error(errors[0]);
                } else {
                    toastr.error("{{ ___('Critical system error.') }}");
                }
            }
        });
    });
});
</script>
@endpush
