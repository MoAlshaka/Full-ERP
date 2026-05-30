@extends('tenant.layouts.master')

@section('title', ___('Create Purchase Order'))

@section('page_title', ___('Create Purchase Order'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.purchase-orders.index') }}">{{ ___('Purchase Orders') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Create') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <form id="orderForm">
            @csrf
            <div class="row">
                <!-- Left Column: Header Info -->
                <div class="col-md-8">
                    <div class="card card-modern border-0 shadow-sm">
                        <div class="card-header bg-white border-bottom-0 py-3">
                            <h5 class="card-title font-weight-bold mb-0 text-primary"><i class="fas fa-file-invoice mr-2"></i> {{ ___('Order Details') }}</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 form-group form-group-modern">
                                    <label>{{ ___('Supplier') }} <span class="text-danger">*</span></label>
                                    <select name="supplier_id" class="form-control form-control-modern select2" required>
                                        <option value="">-- {{ ___('Choose Supplier') }} --</option>
                                        @foreach($suppliers as $supplier)
                                            <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6 form-group form-group-modern">
                                    <label>{{ ___('Warehouse (Expected Delivery)') }} <span class="text-danger">*</span></label>
                                    <select name="warehouse_id" class="form-control form-control-modern select2" required>
                                        <option value="">-- {{ ___('Choose Warehouse') }} --</option>
                                        @foreach($warehouses as $warehouse)
                                            <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-md-6 form-group form-group-modern">
                                    <label>{{ ___('Order Date') }} <span class="text-danger">*</span></label>
                                    <input type="date" name="date" class="form-control form-control-modern" value="{{ date('Y-m-d') }}" required>
                                </div>
                                <div class="col-md-6 form-group form-group-modern">
                                    <label>{{ ___('Expected Delivery Date') }}</label>
                                    <input type="date" name="delivery_date" class="form-control form-control-modern" value="{{ date('Y-m-d', strtotime('+7 days')) }}">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Items Table -->
                    <div class="card card-modern mt-4 border-0 shadow-sm">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center border-bottom-0 py-3">
                            <h5 class="card-title font-weight-bold mb-0 text-primary"><i class="fas fa-list mr-2"></i> {{ ___('Products & Lines') }}</h5>
                            <button type="button" class="btn btn-outline-primary btn-sm px-3" id="btnAddRow" style="border-radius: 50rem;">
                                <i class="fas fa-plus mr-1"></i> {{ ___('Add Row') }}
                            </button>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0" id="itemsTable">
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
                                                <input type="text" class="form-control form-control-modern subtotal-display border-0 bg-transparent font-weight-bold" value="0.00" readonly tabindex="-1">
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

                <!-- Right Column: Summary & Actions -->
                <div class="col-md-4">
                    <div class="card card-modern border-0 shadow-sm sticky-top" style="top: 20px;">
                        <div class="card-header bg-white border-bottom-0 py-3">
                            <h5 class="card-title font-weight-bold mb-0 text-primary"><i class="fas fa-calculator mr-2"></i> {{ ___('Order Summary') }}</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">{{ ___('Total Items') }}</span>
                                <span id="summary-items-count" class="font-weight-bold">1</span>
                            </div>
                            <hr class="my-3">
                            <div class="d-flex justify-content-between mb-4">
                                <h4 class="font-weight-bold">{{ ___('Grand Total') }}</h4>
                                <h4 class="font-weight-bold text-success" id="summary-total">0.00</h4>
                            </div>

                            <div class="form-group form-group-modern mb-4">
                                <label>{{ ___('Internal Notes') }}</label>
                                <textarea name="notes" rows="3" class="form-control form-control-modern" placeholder="{{ ___('Any special instructions for the supplier...') }}"></textarea>
                            </div>

                            <button type="submit" class="btn btn-primary btn-block btn-lg font-weight-bold shadow-sm" style="border-radius: 12px;">
                                <i class="fas fa-check-circle mr-1"></i> {{ ___('Create Order') }}
                            </button>
                            <a href="{{ route('tenant.purchase-orders.index') }}" class="btn btn-light btn-block mt-2 font-weight-bold text-muted">{{ ___('Cancel') }}</a>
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
    let itemIndex = 1;

    $.ajaxSetup({
        headers: {'X-CSRF-TOKEN': '{{ csrf_token() }}'}
    });

    // Dynamic Row Logic
    $('#btnAddRow').click(function() {
        let newRow = $('.item-row:first').clone();
        newRow.find('select.product-select').attr('name', `items[${itemIndex}][product_id]`).val('').trigger('change');
        newRow.find('select.unit-select').attr('name', `items[${itemIndex}][unit_id]`).empty().append('<option value="">-- {{ ___('Select') }} --</option>');
        newRow.find('.qty-input').attr('name', `items[${itemIndex}][quantity]`).val(1);
        newRow.find('.cost-input').attr('name', `items[${itemIndex}][cost_price]`).val(0.00);
        newRow.find('.subtotal-display').val(0.00);
        newRow.find('.btn-remove-row').show();
        
        newRow.find('.select2-container').remove();
        
        $('#itemsTable tbody').append(newRow);
        
        let appendedRow = $('#itemsTable tbody tr:last');
        appendedRow.find('.select2').select2({ theme: 'bootstrap4', width: '100%' });
        itemIndex++;
        updateSummary();
    });

    $(document).on('click', '.btn-remove-row', function() {
        $(this).closest('tr').remove();
        updateSummary();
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

    $(document).on('input', '.qty-input, .cost-input', function() {
        calculateRowSubtotal($(this).closest('tr'));
    });

    function calculateRowSubtotal(row) {
        let qty = parseFloat(row.find('.qty-input').val()) || 0;
        let cost = parseFloat(row.find('.cost-input').val()) || 0;
        let sub = qty * cost;
        row.find('.subtotal-display').val(sub.toFixed(2));
        updateSummary();
    }

    function updateSummary() {
        let total = 0;
        let count = 0;
        $('.subtotal-display').each(function() {
            total += parseFloat($(this).val()) || 0;
            count++;
        });

        $('#summary-total').text(total.toFixed(2));
        $('#summary-items-count').text(count);
    }

    $('#orderForm').on('submit', function(e) {
        e.preventDefault();
        let btn = $(this).find('button[type="submit"]');
        let oldHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> {{ ___('Processing...') }}');

        $.ajax({
            url: "{{ route('tenant.purchase-orders.store') }}",
            type: 'POST',
            data: $(this).serialize(),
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
