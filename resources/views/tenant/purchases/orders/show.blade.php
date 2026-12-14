@extends('tenant.layouts.master')

@section('title', ___('Purchase Order') . ': ' . $purchaseOrder->reference_no)

@section('page_title', ___('Purchase Order Details'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.purchase-orders.index') }}">{{ ___('Purchase Orders') }}</a></li>
    <li class="breadcrumb-item active">{{ $purchaseOrder->reference_no }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <!-- Actions Row -->
        <div class="d-flex justify-content-between mb-4">
            <a href="{{ route('tenant.purchase-orders.index') }}" class="btn btn-light shadow-sm" style="border-radius: 50rem;">
                <i class="fas fa-arrow-left mr-1"></i> {{ ___('Back to List') }}
            </a>
            <div class="d-flex">
                <button onclick="window.print()" class="btn btn-info shadow-sm mr-2" style="border-radius: 50rem;">
                    <i class="fas fa-print mr-1"></i> {{ ___('Print PO') }}
                </button>
                @if($purchaseOrder->status === 'pending')
                <a href="{{ route('tenant.purchases.create', ['po_id' => $purchaseOrder->id]) }}" class="btn btn-success shadow-sm" style="border-radius: 50rem;">
                    <i class="fas fa-file-import mr-1"></i> {{ ___('Convert to Invoice') }}
                </a>
                @endif
            </div>
        </div>

        <div class="row">
            <!-- Left Column: Items List -->
            <div class="col-md-9">
                <div class="card card-modern border-0 shadow-sm overflow-hidden">
                    <div class="card-header bg-white py-3 border-bottom-0">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="card-title font-weight-bold mb-0 text-primary">
                                <i class="fas fa-list-ul mr-2"></i> {{ ___('Order Items') }}
                            </h5>
                            <span class="badge badge-soft-{{ $purchaseOrder->status === 'pending' ? 'warning' : 'success' }} px-3 py-2">
                                {{ strtoupper(___($purchaseOrder->status)) }}
                            </span>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th class="pl-4">{{ ___('Product') }}</th>
                                        <th class="text-center">{{ ___('Unit') }}</th>
                                        <th class="text-center">{{ ___('Ordered Qty') }}</th>
                                        <th class="text-center">{{ ___('Received Qty') }}</th>
                                        <th class="text-right">{{ ___('Cost Price') }}</th>
                                        <th class="text-right pr-4">{{ ___('Subtotal') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($purchaseOrder->items as $item)
                                    <tr>
                                        <td class="pl-4">
                                            <div class="font-weight-bold text-dark">{{ $item->product->name }}</div>
                                            <small class="text-muted">SKU: {{ $item->product->sku }}</small>
                                        </td>
                                        <td class="text-center">{{ $item->unit->short_name ?? '-' }}</td>
                                        <td class="text-center font-weight-bold">{{ number_format($item->quantity, 2) }}</td>
                                        <td class="text-center">
                                            <span class="badge badge-pill badge-soft-{{ $item->received_quantity >= $item->quantity ? 'success' : 'secondary' }}">
                                                {{ number_format($item->received_quantity, 2) }}
                                            </span>
                                        </td>
                                        <td class="text-right">{{ number_format($item->cost_price, 2) }}</td>
                                        <td class="text-right font-weight-bold pr-4 text-primary">{{ number_format($item->subtotal, 2) }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-white py-4">
                        <div class="row justify-content-end">
                            <div class="col-md-4">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">{{ ___('Subtotal') }}</span>
                                    <span class="font-weight-bold">{{ number_format($purchaseOrder->total_amount, 2) }}</span>
                                </div>
                                <hr>
                                <div class="d-flex justify-content-between">
                                    <h5 class="font-weight-bold mb-0">{{ ___('Grand Total') }}</h5>
                                    <h5 class="font-weight-bold text-success mb-0">{{ number_format($purchaseOrder->total_amount, 2) }} {{ tenantCurrency() }}</h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                @if($purchaseOrder->notes)
                <div class="card card-modern mt-4 border-0 shadow-sm">
                    <div class="card-body">
                        <h6 class="font-weight-bold text-muted mb-2">{{ ___('Notes') }}</h6>
                        <p class="mb-0 text-dark">{{ $purchaseOrder->notes }}</p>
                    </div>
                </div>
                @endif
            </div>

            <!-- Right Column: Info Cards -->
            <div class="col-md-3">
                <!-- Supplier Info -->
                <div class="card card-modern border-0 shadow-sm mb-4">
                    <div class="card-body">
                        <h6 class="text-muted font-weight-bold mb-3 text-uppercase small">{{ ___('Supplier Info') }}</h6>
                        <div class="font-weight-bold text-dark mb-1" style="font-size: 1.1rem;">{{ $purchaseOrder->supplier->name }}</div>
                        <div class="text-muted small mb-1"><i class="fas fa-phone mr-1"></i> {{ $purchaseOrder->supplier->phone }}</div>
                        <div class="text-muted small"><i class="fas fa-map-marker-alt mr-1"></i> {{ $purchaseOrder->supplier->address }}</div>
                    </div>
                </div>

                <!-- Delivery Info -->
                <div class="card card-modern border-0 shadow-sm mb-4">
                    <div class="card-body">
                        <h6 class="text-muted font-weight-bold mb-3 text-uppercase small">{{ ___('Delivery & Meta') }}</h6>
                        <div class="mb-3">
                            <label class="text-muted x-small d-block mb-0">{{ ___('Reference #') }}</label>
                            <span class="font-weight-bold text-dark">{{ $purchaseOrder->reference_no }}</span>
                        </div>
                        <div class="mb-3">
                            <label class="text-muted x-small d-block mb-0">{{ ___('Order Date') }}</label>
                            <span class="font-weight-bold text-dark">{{ $purchaseOrder->date->format('Y-m-d') }}</span>
                        </div>
                        <div class="mb-3">
                            <label class="text-muted x-small d-block mb-0">{{ ___('Expected Delivery') }}</label>
                            <span class="font-weight-bold text-primary">{{ $purchaseOrder->delivery_date ? $purchaseOrder->delivery_date->format('Y-m-d') : '-' }}</span>
                        </div>
                        <div class="mb-0">
                            <label class="text-muted x-small d-block mb-0">{{ ___('Created By') }}</label>
                            <span class="font-weight-bold text-dark">{{ $purchaseOrder->user->name ?? 'System' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    .btn, .breadcrumb, .main-footer, .control-sidebar { display: none !important; }
    .content-wrapper { margin: 0 !important; padding: 0 !important; background: white !important; }
    .card { box-shadow: none !important; border: 1px solid #eee !important; }
    .shadow-sm { box-shadow: none !important; }
}
</style>
@endsection
