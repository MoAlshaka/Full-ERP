@extends('tenant.layouts.master')

@section('title', ___('Quotation') . ' ' . $quotation->reference_number)
@section('page_title', ___('Quotation Details'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.sales.index') }}">{{ ___('Sales') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('tenant.quotations.index') }}">{{ ___('Quotations') }}</a></li>
    <li class="breadcrumb-item active">{{ $quotation->reference_number }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="row mb-3 no-print">
            <div class="col-12 d-flex justify-content-between">
                <div>
                    @if($quotation->status === 'draft')
                        <span class="badge badge-secondary py-2 px-3">{{ ___('Draft') }}</span>
                    @elseif($quotation->status === 'sent')
                        <span class="badge badge-primary py-2 px-3">{{ ___('Sent') }}</span>
                    @elseif($quotation->status === 'accepted')
                        <span class="badge badge-success py-2 px-3">{{ ___('Accepted') }}</span>
                    @elseif($quotation->status === 'rejected')
                        <span class="badge badge-danger py-2 px-3">{{ ___('Rejected') }}</span>
                    @elseif($quotation->status === 'converted')
                        <span class="badge badge-info py-2 px-3">{{ ___('Converted') }}</span>
                    @endif
                </div>
                <div class="d-flex gap-2 align-items-center flex-wrap">
                    @if(in_array($quotation->status, ['sent', 'accepted']))
                        @can('create quotations')
                        <button type="button" class="btn btn-success mr-2" style="border-radius: 50rem;" data-toggle="modal" data-target="#convertModal">
                            <i class="fas fa-exchange-alt"></i> {{ ___('Convert to Invoice') }}
                        </button>
                        @endcan
                    @endif
                    @if($quotation->salesInvoice)
                        <a href="{{ route('tenant.sales.show', $quotation->salesInvoice) }}" class="btn btn-info mr-2" style="border-radius: 50rem;">
                            <i class="fas fa-file-invoice"></i> {{ ___('View Invoice') }}
                        </a>
                    @endif
                    @can('edit quotations')
                    @if($quotation->status !== 'converted')
                    <form action="{{ route('tenant.quotations.update', $quotation) }}" method="POST" class="d-inline mr-2">
                        @csrf
                        @method('PUT')
                        <select name="status" class="form-control form-control-sm d-inline w-auto" onchange="this.form.submit()">
                            <option value="draft" {{ $quotation->status === 'draft' ? 'selected' : '' }}>{{ ___('Draft') }}</option>
                            <option value="sent" {{ $quotation->status === 'sent' ? 'selected' : '' }}>{{ ___('Mark as Sent') }}</option>
                            <option value="accepted" {{ $quotation->status === 'accepted' ? 'selected' : '' }}>{{ ___('Mark as Accepted') }}</option>
                            <option value="rejected" {{ $quotation->status === 'rejected' ? 'selected' : '' }}>{{ ___('Mark as Rejected') }}</option>
                        </select>
                    </form>
                    <a href="{{ route('tenant.quotations.edit', $quotation) }}" class="btn btn-warning mr-2" style="border-radius: 50rem;">
                        <i class="fas fa-edit"></i> {{ ___('Edit') }}
                    </a>
                    @endif
                    @endcan
                    <button onclick="window.print()" class="btn btn-light" style="border-radius: 50rem; border: 1px solid var(--glass-border);">
                        <i class="fas fa-print"></i> {{ ___('Print') }}
                    </button>
                </div>
            </div>
        </div>

        <div class="card card-modern p-4" id="printable">
            <div class="row mb-4">
                <div class="col-sm-6">
                    <h3 class="font-weight-bold text-primary mb-0">{{ ___('QUOTATION') }}</h3>
                    <div class="text-muted mt-1">{{ $quotation->reference_number }}</div>
                </div>
                <div class="col-sm-6 text-right">
                    <h5 class="font-weight-bold">{{ tenant('name') }}</h5>
                    <div class="text-muted small">
                        @if(tenant('address'))
                            <div>{{ tenant('address') }}</div>
                        @endif
                        @if(tenant('phone'))
                            <div>{{ tenant('phone') }}</div>
                        @endif
                        @if(tenant('email'))
                            <div>{{ tenant('email') }}</div>
                        @endif
                    </div>
                </div>
            </div>

            <hr class="my-4">

            <div class="row mb-5">
                <div class="col-sm-6">
                    <h6 class="text-muted mb-2">{{ ___('Quotation To:') }}</h6>
                    <h5 class="font-weight-bold">{{ $quotation->customer->name ?? ___('Walk-in Customer') }}</h5>
                    @if($quotation->customer)
                    <div class="text-muted small">
                        <div>{{ $quotation->customer->address }}</div>
                        <div>{{ $quotation->customer->phone }}</div>
                        <div>{{ $quotation->customer->email }}</div>
                    </div>
                    @endif
                </div>
                <div class="col-sm-6 text-right">
                    <table class="table table-sm table-borderless d-inline-block text-left w-auto m-0">
                        <tr>
                            <td class="text-muted pr-4">{{ ___('Date:') }}</td>
                            <td class="font-weight-bold">{{ $quotation->date->format('Y-m-d') }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted pr-4">{{ ___('Valid Until:') }}</td>
                            <td class="font-weight-bold">{{ $quotation->valid_until ? $quotation->valid_until->format('Y-m-d') : '-' }}</td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="table-responsive mb-4">
                <table class="table table-striped table-bordered">
                    <thead class="bg-light">
                        <tr>
                            <th>#</th>
                            <th>{{ ___('Description') }}</th>
                            <th class="text-center">{{ ___('Quantity') }}</th>
                            <th class="text-right">{{ ___('Unit Price') }}</th>
                            <th class="text-right">{{ ___('Amount') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($quotation->items as $index => $item)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td class="font-weight-bold">{{ $item->product_name ?? $item->product->name ?? '-' }}</td>
                            <td class="text-center">{{ number_format($item->quantity, 2) }}</td>
                            <td class="text-right">{{ number_format($item->unit_price, 2) }}</td>
                            <td class="text-right">{{ number_format($item->total, 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="row">
                <div class="col-sm-6">
                    @if($quotation->notes)
                    <div class="mt-4">
                        <h6 class="text-muted">{{ ___('Terms & Conditions / Notes') }}</h6>
                        <p class="small text-dark bg-light p-3 rounded" style="border: 1px solid #eee;">
                            {!! nl2br(e($quotation->notes)) !!}
                        </p>
                    </div>
                    @endif
                </div>
                <div class="col-sm-6">
                    <table class="table table-borderless table-sm">
                        <tr>
                            <td class="text-right text-muted">{{ ___('Subtotal') }}:</td>
                            <td class="text-right w-25">{{ number_format($quotation->subtotal, 2) }}</td>
                        </tr>
                        @if($quotation->discount > 0)
                        <tr>
                            <td class="text-right text-muted">{{ ___('Discount') }}:</td>
                            <td class="text-right text-danger">- {{ number_format($quotation->discount, 2) }}</td>
                        </tr>
                        @endif
                        @if($quotation->tax_amount > 0)
                        <tr>
                            <td class="text-right text-muted">{{ ___('Tax') }}:</td>
                            <td class="text-right">{{ number_format($quotation->tax_amount, 2) }}</td>
                        </tr>
                        @endif
                        <tr class="border-top">
                            <td class="text-right font-weight-bold h5 pt-3">{{ ___('Total Amount') }}:</td>
                            <td class="text-right font-weight-bold h5 text-primary pt-3">{{ number_format($quotation->total_amount, 2) }}</td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <div class="row mt-5 print-only">
                <div class="col-12 text-center text-muted small">
                    {{ ___('Thank you for your business!') }}
                </div>
            </div>
        </div>
    </div>
</div>

@if(in_array($quotation->status, ['sent', 'accepted']))
<div class="modal fade no-print" id="convertModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: var(--radius-lg);">
            <form action="{{ route('tenant.quotations.convert', $quotation) }}" method="POST">
                @csrf
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title font-weight-bold">{{ ___('Convert to Invoice') }}</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group form-group-modern">
                        <label>{{ ___('Warehouse') }} <span class="text-danger">*</span></label>
                        <select name="warehouse_id" class="form-control form-control-modern" required>
                            <option value="">-- {{ ___('Select Warehouse') }} --</option>
                            @foreach($warehouses as $warehouse)
                                <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group form-group-modern">
                        <label>{{ ___('Payment Method') }} <span class="text-danger">*</span></label>
                        <select name="payment_method" class="form-control form-control-modern" required>
                            <option value="cash">{{ ___('Cash') }}</option>
                            <option value="credit">{{ ___('Credit') }}</option>
                            <option value="bank">{{ ___('Bank') }}</option>
                        </select>
                    </div>
                    <div class="form-group form-group-modern">
                        <label>{{ ___('Paid Amount') }}</label>
                        <input type="number" step="0.001" min="0" name="paid_amount" class="form-control form-control-modern" value="0">
                    </div>
                    <div class="form-group form-group-modern">
                        <label>{{ ___('Invoice Date') }}</label>
                        <input type="date" name="date" class="form-control form-control-modern" value="{{ date('Y-m-d') }}">
                    </div>
                </div>
                <div class="modal-footer border-top-0">
                    <button type="button" class="btn btn-light" data-dismiss="modal">{{ ___('Cancel') }}</button>
                    <button type="submit" class="btn btn-success">{{ ___('Convert') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@push('styles')
<style>
.print-only { display: none; }
@media print {
    .no-print { display: none !important; }
    .print-only { display: block !important; }
    .sidebar-wrapper, .navbar, .breadcrumb, .content-header { display: none !important; }
    .content { margin: 0 !important; padding: 0 !important; }
    .card { border: none !important; box-shadow: none !important; border-radius: 0 !important; }
    body { background-color: white !important; }
}
</style>
@endpush
