@extends('tenant.layouts.master')

@section('title', ___('Create Quotation'))
@section('page_title', ___('Create Quotation'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.sales.index') }}">{{ ___('Sales') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('tenant.quotations.index') }}">{{ ___('Quotations') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Create') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="card card-modern">
            <div class="card-header border-0 bg-transparent py-3">
                <h5 class="card-title font-weight-bold mb-0">{{ ___('Quotation Details') }}</h5>
            </div>
            <div class="card-body">
                <form action="{{ route('tenant.quotations.store') }}" method="POST" id="quotationForm">
                    @csrf
                    
                    <div class="row">
                        <div class="col-md-3 form-group-modern mb-3">
                            <label>{{ ___('Reference No.') }} <span class="text-danger">*</span></label>
                            <input type="text" name="reference_number" class="form-control form-control-modern" value="{{ old('reference_number', $refNumber) }}" required>
                        </div>
                        <div class="col-md-3 form-group-modern mb-3">
                            <label>{{ ___('Date') }} <span class="text-danger">*</span></label>
                            <input type="date" name="date" class="form-control form-control-modern" value="{{ old('date', date('Y-m-d')) }}" required>
                        </div>
                        <div class="col-md-3 form-group-modern mb-3">
                            <label>{{ ___('Valid Until') }}</label>
                            <input type="date" name="valid_until" class="form-control form-control-modern" value="{{ old('valid_until', date('Y-m-d', strtotime('+30 days'))) }}">
                        </div>
                        <div class="col-md-3 form-group-modern mb-3">
                            <label>{{ ___('Customer') }} <span class="text-danger">*</span></label>
                            <select name="customer_id" class="form-control form-control-modern select2" required>
                                <option value="">-- {{ ___('Select Customer') }} --</option>
                                @foreach($customers as $customer)
                                    <option value="{{ $customer->id }}" {{ old('customer_id') == $customer->id ? 'selected' : '' }}>{{ $customer->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mt-4 mb-3">
                        <h6 class="font-weight-bold">{{ ___('Items') }}</h6>
                        <div class="table-responsive">
                            <table class="table table-bordered" id="itemsTable">
                                <thead class="bg-light">
                                    <tr>
                                        <th width="40%">{{ ___('Product') }}</th>
                                        <th width="15%">{{ ___('Quantity') }}</th>
                                        <th width="20%">{{ ___('Unit Price') }}</th>
                                        <th width="20%">{{ ___('Total') }}</th>
                                        <th width="5%"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr class="item-row">
                                        <td>
                                            <select name="items[0][product_id]" class="form-control product-select" required onchange="calculateRow(this)">
                                                <option value="">-- {{ ___('Select Product') }} --</option>
                                                @foreach($products as $p)
                                                    <option value="{{ $p->id }}" data-price="{{ $p->price }}">{{ $p->name }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" min="0.01" name="items[0][quantity]" class="form-control item-qty" value="1" required onkeyup="calculateRow(this)" onchange="calculateRow(this)">
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" min="0" name="items[0][unit_price]" class="form-control item-price" required onkeyup="calculateRow(this)" onchange="calculateRow(this)">
                                        </td>
                                        <td>
                                            <input type="text" class="form-control item-total" readonly value="0.00">
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-light text-danger" onclick="removeRow(this)"><i class="fas fa-trash"></i></button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                            <button type="button" class="btn btn-sm btn-light" onclick="addRow()"><i class="fas fa-plus"></i> {{ ___('Add Item') }}</button>
                        </div>
                    </div>

                    <div class="row justify-content-end mt-4">
                        <div class="col-md-4">
                            <table class="table table-borderless">
                                <tr>
                                    <td class="text-right font-weight-bold">{{ ___('Subtotal') }}</td>
                                    <td><input type="text" id="subtotal" class="form-control form-control-modern text-right" readonly value="0.00"></td>
                                </tr>
                                <tr>
                                    <td class="text-right">{{ ___('Discount') }}</td>
                                    <td><input type="number" step="0.01" min="0" name="discount" id="discount" class="form-control form-control-modern text-right" value="0.00" onkeyup="calculateTotals()" onchange="calculateTotals()"></td>
                                </tr>
                                <tr>
                                    <td class="text-right">{{ ___('Tax Amount') }}</td>
                                    <td><input type="number" step="0.01" min="0" name="tax_amount" id="tax_amount" class="form-control form-control-modern text-right" value="0.00" onkeyup="calculateTotals()" onchange="calculateTotals()"></td>
                                </tr>
                                <tr>
                                    <td class="text-right font-weight-bold h5">{{ ___('Total Amount') }}</td>
                                    <td><input type="text" id="total_amount" class="form-control form-control-modern text-right font-weight-bold h5 text-primary" readonly value="0.00"></td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="row mt-3">
                        <div class="col-md-12 form-group-modern mb-3">
                            <label>{{ ___('Terms & Conditions / Notes') }}</label>
                            <textarea name="notes" class="form-control form-control-modern" rows="3">{{ old('notes') }}</textarea>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <a href="{{ route('tenant.quotations.index') }}" class="btn btn-light" style="border-radius: 50rem;">
                            {{ ___('Cancel') }}
                        </a>
                        <button type="submit" class="btn btn-modern-primary ml-2">
                            <i class="fas fa-save"></i> {{ ___('Save Quotation') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let rowIdx = 1;
    function addRow() {
        let options = '<option value="">-- {{ ___('Select Product') }} --</option>';
        @foreach($products as $p)
            options += `<option value="{{ $p->id }}" data-price="{{ $p->price }}">{{ $p->name }}</option>`;
        @endforeach

        let tr = `
            <tr class="item-row">
                <td>
                    <select name="items[${rowIdx}][product_id]" class="form-control product-select" required onchange="calculateRow(this)">
                        ${options}
                    </select>
                </td>
                <td>
                    <input type="number" step="0.01" min="0.01" name="items[${rowIdx}][quantity]" class="form-control item-qty" value="1" required onkeyup="calculateRow(this)" onchange="calculateRow(this)">
                </td>
                <td>
                    <input type="number" step="0.01" min="0" name="items[${rowIdx}][unit_price]" class="form-control item-price" required onkeyup="calculateRow(this)" onchange="calculateRow(this)">
                </td>
                <td>
                    <input type="text" class="form-control item-total" readonly value="0.00">
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-light text-danger" onclick="removeRow(this)"><i class="fas fa-trash"></i></button>
                </td>
            </tr>
        `;
        $('#itemsTable tbody').append(tr);
        rowIdx++;
    }

    function removeRow(btn) {
        if ($('.item-row').length > 1) {
            $(btn).closest('tr').remove();
            calculateTotals();
        }
    }

    function calculateRow(element) {
        let row = $(element).closest('tr');
        
        // if product changed, update price
        if ($(element).hasClass('product-select')) {
            let price = $(element).find(':selected').data('price') || 0;
            row.find('.item-price').val(price);
        }

        let qty = parseFloat(row.find('.item-qty').val()) || 0;
        let price = parseFloat(row.find('.item-price').val()) || 0;
        let total = qty * price;
        
        row.find('.item-total').val(total.toFixed(2));
        calculateTotals();
    }

    function calculateTotals() {
        let subtotal = 0;
        $('.item-total').each(function() {
            subtotal += parseFloat($(this).val()) || 0;
        });
        $('#subtotal').val(subtotal.toFixed(2));

        let discount = parseFloat($('#discount').val()) || 0;
        let tax = parseFloat($('#tax_amount').val()) || 0;
        let total = subtotal - discount + tax;

        $('#total_amount').val(total.toFixed(2));
    }
</script>
@endpush
