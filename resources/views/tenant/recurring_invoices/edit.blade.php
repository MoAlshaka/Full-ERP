@extends('tenant.layouts.master')

@section('title', ___('Edit Recurring Invoice'))

@section('page_title', ___('Edit Recurring Invoice'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.recurring-invoices.index') }}">{{ ___('Recurring Invoices') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('tenant.recurring-invoices.show', $recurringInvoice) }}">{{ $recurringInvoice->title }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Edit') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="card card-modern">
            <div class="card-body">
                <form action="{{ route('tenant.recurring-invoices.update', $recurringInvoice) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="row">
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Title') }} <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control form-control-modern" value="{{ $recurringInvoice->title }}" required>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Customer') }} <span class="text-danger">*</span></label>
                            <select name="customer_id" class="form-control form-control-modern" required>
                                <option value="">{{ ___('Select Customer') }}</option>
                                @foreach($customers as $customer)
                                    <option value="{{ $customer->id }}" {{ $recurringInvoice->customer_id == $customer->id ? 'selected' : '' }}>{{ $customer->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Warehouse') }}</label>
                            <select name="warehouse_id" class="form-control form-control-modern">
                                <option value="">{{ ___('Select Warehouse') }}</option>
                                @foreach($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}" {{ $recurringInvoice->warehouse_id == $warehouse->id ? 'selected' : '' }}>{{ $warehouse->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 form-group form-group-modern">
                            <label>{{ ___('End Date') }}</label>
                            <input type="date" name="end_date" class="form-control form-control-modern" value="{{ $recurringInvoice->end_date }}">
                        </div>
                        <div class="col-md-4 form-group form-group-modern">
                            <label>{{ ___('Frequency') }} <span class="text-danger">*</span></label>
                            <select name="frequency" class="form-control form-control-modern" required>
                                <option value="daily" {{ $recurringInvoice->frequency == 'daily' ? 'selected' : '' }}>{{ ___('Daily') }}</option>
                                <option value="weekly" {{ $recurringInvoice->frequency == 'weekly' ? 'selected' : '' }}>{{ ___('Weekly') }}</option>
                                <option value="bi_weekly" {{ $recurringInvoice->frequency == 'bi_weekly' ? 'selected' : '' }}>{{ ___('Bi-Weekly') }}</option>
                                <option value="monthly" {{ $recurringInvoice->frequency == 'monthly' ? 'selected' : '' }}>{{ ___('Monthly') }}</option>
                                <option value="quarterly" {{ $recurringInvoice->frequency == 'quarterly' ? 'selected' : '' }}>{{ ___('Quarterly') }}</option>
                                <option value="semi_annually" {{ $recurringInvoice->frequency == 'semi_annually' ? 'selected' : '' }}>{{ ___('Semi-Annually') }}</option>
                                <option value="annually" {{ $recurringInvoice->frequency == 'annually' ? 'selected' : '' }}>{{ ___('Annually') }}</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group form-group-modern">
                            <label>{{ ___('Day of Month') }}</label>
                            <input type="number" name="day_of_month" class="form-control form-control-modern" value="{{ $recurringInvoice->day_of_month }}" min="1" max="31">
                        </div>
                        <div class="col-md-12 form-group form-group-modern">
                            <label>{{ ___('Description') }}</label>
                            <textarea name="description" class="form-control form-control-modern" rows="2">{{ $recurringInvoice->description }}</textarea>
                        </div>
                        <div class="col-md-12 form-group form-group-modern">
                            <label>{{ ___('Notes') }}</label>
                            <textarea name="notes" class="form-control form-control-modern" rows="2">{{ $recurringInvoice->notes }}</textarea>
                        </div>
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save mr-1"></i> {{ ___('Update Recurring Invoice') }}
                            </button>
                            <a href="{{ route('tenant.recurring-invoices.show', $recurringInvoice) }}" class="btn btn-secondary">
                                {{ ___('Cancel') }}
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
