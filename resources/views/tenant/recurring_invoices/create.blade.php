@extends('tenant.layouts.master')

@section('title', ___('Add Recurring Invoice'))

@section('page_title', ___('Add Recurring Invoice'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.recurring-invoices.index') }}">{{ ___('Recurring Invoices') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Add Recurring Invoice') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="card card-modern">
            <div class="card-body">
                <form action="{{ route('tenant.recurring-invoices.store') }}" method="POST">
                    @csrf
                    <div class="row">
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Title') }} <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control form-control-modern" required>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Customer') }} <span class="text-danger">*</span></label>
                            <select name="customer_id" class="form-control form-control-modern" required>
                                <option value="">{{ ___('Select Customer') }}</option>
                                @foreach($customers as $customer)
                                    <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Warehouse') }}</label>
                            <select name="warehouse_id" class="form-control form-control-modern">
                                <option value="">{{ ___('Select Warehouse') }}</option>
                                @foreach($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Start Date') }} <span class="text-danger">*</span></label>
                            <input type="date" name="start_date" class="form-control form-control-modern" required>
                        </div>
                        <div class="col-md-4 form-group form-group-modern">
                            <label>{{ ___('End Date') }}</label>
                            <input type="date" name="end_date" class="form-control form-control-modern">
                        </div>
                        <div class="col-md-4 form-group form-group-modern">
                            <label>{{ ___('Frequency') }} <span class="text-danger">*</span></label>
                            <select name="frequency" class="form-control form-control-modern" required>
                                <option value="daily">{{ ___('Daily') }}</option>
                                <option value="weekly">{{ ___('Weekly') }}</option>
                                <option value="bi_weekly">{{ ___('Bi-Weekly') }}</option>
                                <option value="monthly" selected>{{ ___('Monthly') }}</option>
                                <option value="quarterly">{{ ___('Quarterly') }}</option>
                                <option value="semi_annually">{{ ___('Semi-Annually') }}</option>
                                <option value="annually">{{ ___('Annually') }}</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group form-group-modern">
                            <label>{{ ___('Day of Month') }}</label>
                            <input type="number" name="day_of_month" class="form-control form-control-modern" min="1" max="31">
                        </div>
                        <div class="col-md-12 form-group form-group-modern">
                            <label>{{ ___('Description') }}</label>
                            <textarea name="description" class="form-control form-control-modern" rows="2"></textarea>
                        </div>
                        
                        <div class="col-md-12">
                            <h5>{{ ___('Invoice Items') }}</h5>
                            <div id="items-container">
                                <div class="item-row row mb-2">
                                    <div class="col-md-4">
                                        <input type="text" name="items[0][description]" class="form-control form-control-modern" placeholder="{{ ___('Description') }}" required>
                                    </div>
                                    <div class="col-md-2">
                                        <input type="number" step="0.01" name="items[0][quantity]" class="form-control form-control-modern" placeholder="{{ ___('Qty') }}" value="1" required>
                                    </div>
                                    <div class="col-md-3">
                                        <input type="number" step="0.01" name="items[0][unit_price]" class="form-control form-control-modern" placeholder="{{ ___('Price') }}" required>
                                    </div>
                                    <div class="col-md-2">
                                        <input type="number" step="0.01" name="items[0][discount]" class="form-control form-control-modern" placeholder="{{ ___('Discount') }}" value="0">
                                    </div>
                                    <div class="col-md-1">
                                        <button type="button" class="btn btn-danger btn-sm remove-item"><i class="fas fa-times"></i></button>
                                    </div>
                                </div>
                            </div>
                            <button type="button" class="btn btn-secondary btn-sm" id="add-item">
                                <i class="fas fa-plus"></i> {{ ___('Add Item') }}
                            </button>
                        </div>

                        <div class="col-md-12 form-group form-group-modern mt-3">
                            <label>{{ ___('Notes') }}</label>
                            <textarea name="notes" class="form-control form-control-modern" rows="2"></textarea>
                        </div>
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save mr-1"></i> {{ ___('Save Recurring Invoice') }}
                            </button>
                            <a href="{{ route('tenant.recurring-invoices.index') }}" class="btn btn-secondary">
                                {{ ___('Cancel') }}
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@section('scripts')
<script>
$(document).ready(function() {
    let itemCount = 1;
    
    $('#add-item').click(function() {
        let html = `
            <div class="item-row row mb-2">
                <div class="col-md-4">
                    <input type="text" name="items[${itemCount}][description]" class="form-control form-control-modern" placeholder="{{ ___('Description') }}" required>
                </div>
                <div class="col-md-2">
                    <input type="number" step="0.01" name="items[${itemCount}][quantity]" class="form-control form-control-modern" placeholder="{{ ___('Qty') }}" value="1" required>
                </div>
                <div class="col-md-3">
                    <input type="number" step="0.01" name="items[${itemCount}][unit_price]" class="form-control form-control-modern" placeholder="{{ ___('Price') }}" required>
                </div>
                <div class="col-md-2">
                    <input type="number" step="0.01" name="items[${itemCount}][discount]" class="form-control form-control-modern" placeholder="{{ ___('Discount') }}" value="0">
                </div>
                <div class="col-md-1">
                    <button type="button" class="btn btn-danger btn-sm remove-item"><i class="fas fa-times"></i></button>
                </div>
            </div>
        `;
        $('#items-container').append(html);
        itemCount++;
    });
    
    $(document).on('click', '.remove-item', function() {
        if ($('.item-row').length > 1) {
            $(this).closest('.item-row').remove();
        }
    });
});
</script>
@endsection
