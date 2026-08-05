@extends('tenant.layouts.master')

@section('title', ___('Purchase Return') . ' ' . $purchase_return->return_no)
@section('page_title', ___('Return Details'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.purchase-returns.index') }}">{{ ___('Purchase Returns') }}</a></li>
    <li class="breadcrumb-item active">{{ $purchase_return->return_no }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="row mb-3 no-print">
            <div class="col-12 d-flex justify-content-between">
                <div>
                    <span class="badge badge-soft-success py-2 px-3">{{ ___($purchase_return->status) }}</span>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('tenant.purchase-returns.index') }}" class="btn btn-light" style="border-radius: 50rem; border: 1px solid var(--glass-border);">
                        <i class="fas fa-arrow-left"></i> {{ ___('Back') }}
                    </a>
                    <button onclick="window.print()" class="btn btn-light" style="border-radius: 50rem; border: 1px solid var(--glass-border);">
                        <i class="fas fa-print"></i> {{ ___('Print') }}
                    </button>
                </div>
            </div>
        </div>

        <div class="card card-modern p-4" id="printable">
            <div class="row mb-4">
                <div class="col-sm-6">
                    <h3 class="font-weight-bold text-warning mb-0">{{ ___('PURCHASE RETURN') }}</h3>
                    <div class="text-muted mt-1">{{ $purchase_return->return_no }}</div>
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
                    </div>
                </div>
            </div>

            <hr class="my-4">

            <div class="row mb-5">
                <div class="col-sm-6">
                    <h6 class="text-muted mb-2">{{ ___('Supplier:') }}</h6>
                    <h5 class="font-weight-bold">{{ $purchase_return->supplier->name ?? '-' }}</h5>
                    @if($purchase_return->supplier)
                    <div class="text-muted small">
                        <div>{{ $purchase_return->supplier->address }}</div>
                        <div>{{ $purchase_return->supplier->phone }}</div>
                    </div>
                    @endif
                </div>
                <div class="col-sm-6 text-right">
                    <table class="table table-sm table-borderless d-inline-block text-left w-auto m-0">
                        <tr>
                            <td class="text-muted pr-4">{{ ___('Date:') }}</td>
                            <td class="font-weight-bold">{{ $purchase_return->date }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted pr-4">{{ ___('Warehouse:') }}</td>
                            <td class="font-weight-bold">{{ $purchase_return->warehouse->name ?? '-' }}</td>
                        </tr>
                        @if($purchase_return->originalInvoice)
                        <tr>
                            <td class="text-muted pr-4">{{ ___('Original Invoice:') }}</td>
                            <td class="font-weight-bold">{{ $purchase_return->originalInvoice->reference_no ?? $purchase_return->originalInvoice->invoice_no ?? '-' }}</td>
                        </tr>
                        @endif
                    </table>
                </div>
            </div>

            <div class="table-responsive mb-4">
                <table class="table table-striped table-bordered">
                    <thead class="bg-light">
                        <tr>
                            <th>#</th>
                            <th>{{ ___('Product') }}</th>
                            <th class="text-center">{{ ___('Quantity') }}</th>
                            <th class="text-right">{{ ___('Unit Price') }}</th>
                            <th class="text-right">{{ ___('Subtotal') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($purchase_return->items as $index => $item)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td class="font-weight-bold">{{ $item->product->name ?? '-' }}</td>
                            <td class="text-center">{{ number_format($item->quantity, 2) }}</td>
                            <td class="text-right">{{ number_format($item->unit_price, 2) }}</td>
                            <td class="text-right">{{ number_format($item->subtotal, 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="row">
                <div class="col-sm-6">
                    @if($purchase_return->notes)
                    <div class="mt-4">
                        <h6 class="text-muted">{{ ___('Notes') }}</h6>
                        <p class="small text-dark bg-light p-3 rounded" style="border: 1px solid #eee;">
                            {!! nl2br(e($purchase_return->notes)) !!}
                        </p>
                    </div>
                    @endif
                </div>
                <div class="col-sm-6">
                    <table class="table table-borderless table-sm">
                        @if($purchase_return->discount_amount > 0)
                        <tr>
                            <td class="text-right text-muted">{{ ___('Discount') }}:</td>
                            <td class="text-right text-danger">- {{ number_format($purchase_return->discount_amount, 2) }}</td>
                        </tr>
                        @endif
                        @if($purchase_return->tax_amount > 0)
                        <tr>
                            <td class="text-right text-muted">{{ ___('Tax') }}:</td>
                            <td class="text-right">{{ number_format($purchase_return->tax_amount, 2) }}</td>
                        </tr>
                        @endif
                        <tr class="border-top">
                            <td class="text-right font-weight-bold h5 pt-3">{{ ___('Total Refund') }}:</td>
                            <td class="text-right font-weight-bold h5 text-danger pt-3">{{ number_format($purchase_return->total_amount, 2) }}</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
@media print {
    .no-print { display: none !important; }
    .sidebar-wrapper, .navbar, .breadcrumb, .content-header { display: none !important; }
    .content { margin: 0 !important; padding: 0 !important; }
    .card { border: none !important; box-shadow: none !important; border-radius: 0 !important; }
    body { background-color: white !important; }
}
</style>
@endpush
