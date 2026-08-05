@extends('tenant.layouts.master')

@section('title', ___('Edit Quotation') . ' ' . $quotation->reference_number)
@section('page_title', ___('Edit Quotation'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.quotations.index') }}">{{ ___('Quotations') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('tenant.quotations.show', $quotation) }}">{{ $quotation->reference_number }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Edit') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-5">
                <div class="card card-modern">
                    <div class="card-header border-0 bg-transparent py-3">
                        <h5 class="card-title font-weight-bold mb-0">{{ ___('Update Status') }}</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('tenant.quotations.update', $quotation) }}" method="POST">
                            @csrf
                            @method('PUT')

                            <div class="form-group-modern mb-3">
                                <label>{{ ___('Reference') }}</label>
                                <input type="text" class="form-control form-control-modern" value="{{ $quotation->reference_number }}" readonly>
                            </div>

                            <div class="form-group-modern mb-3">
                                <label>{{ ___('Customer') }}</label>
                                <input type="text" class="form-control form-control-modern" value="{{ $quotation->customer->name ?? '-' }}" readonly>
                            </div>

                            <div class="form-group-modern mb-3">
                                <label>{{ ___('Status') }} <span class="text-danger">*</span></label>
                                <select name="status" class="form-control form-control-modern" required>
                                    <option value="draft" {{ old('status', $quotation->status) === 'draft' ? 'selected' : '' }}>{{ ___('Draft') }}</option>
                                    <option value="sent" {{ old('status', $quotation->status) === 'sent' ? 'selected' : '' }}>{{ ___('Sent') }}</option>
                                    <option value="accepted" {{ old('status', $quotation->status) === 'accepted' ? 'selected' : '' }}>{{ ___('Accepted') }}</option>
                                    <option value="rejected" {{ old('status', $quotation->status) === 'rejected' ? 'selected' : '' }}>{{ ___('Rejected') }}</option>
                                </select>
                            </div>

                            <div class="d-flex justify-content-between mt-4">
                                <a href="{{ route('tenant.quotations.show', $quotation) }}" class="btn btn-secondary">
                                    {{ ___('Cancel') }}
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> {{ ___('Update Status') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card card-modern">
                    <div class="card-header border-0 bg-transparent py-3">
                        <h5 class="card-title font-weight-bold mb-0">{{ ___('Quotation Items') }}</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th>#</th>
                                        <th>{{ ___('Product') }}</th>
                                        <th class="text-center">{{ ___('Quantity') }}</th>
                                        <th class="text-right">{{ ___('Unit Price') }}</th>
                                        <th class="text-right">{{ ___('Total') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($quotation->items as $index => $item)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>{{ $item->product_name ?? $item->product->name ?? '-' }}</td>
                                        <td class="text-center">{{ number_format($item->quantity, 2) }}</td>
                                        <td class="text-right">{{ number_format($item->unit_price, 2) }}</td>
                                        <td class="text-right">{{ number_format($item->total, 2) }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th colspan="4" class="text-right">{{ ___('Total Amount') }}</th>
                                        <th class="text-right text-primary">{{ number_format($quotation->total_amount, 2) }}</th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
