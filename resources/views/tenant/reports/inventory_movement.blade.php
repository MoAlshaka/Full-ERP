@extends('tenant.layouts.master')

@section('title', ___('Inventory Movement Report'))
@section('page_title', ___('Inventory Movement'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.reports.inventory-movement') }}">{{ ___('Reports') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Inventory Movement') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">

        {{-- Filter Card --}}
        <div class="card card-modern mb-4 no-print">
            <div class="card-body">
                <form method="GET" action="">
                    <div class="row align-items-end">
                        <div class="col-md-3 form-group-modern">
                            <label>{{ ___('Product') }} <span class="text-danger">*</span></label>
                            <select name="product_id" class="form-control form-control-modern select2" required>
                                <option value="">-- {{ ___('Choose Product') }} --</option>
                                @foreach($products as $p)
                                    <option value="{{ $p->id }}" {{ $productId == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 form-group-modern">
                            <label>{{ ___('Warehouse (Optional)') }}</label>
                            <select name="warehouse_id" class="form-control form-control-modern select2">
                                <option value="">-- {{ ___('All Warehouses') }} --</option>
                                @foreach($warehouses as $w)
                                    <option value="{{ $w->id }}" {{ $warehouseId == $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 form-group-modern">
                            <label>{{ ___('From Date') }}</label>
                            <input type="date" name="from" class="form-control form-control-modern" value="{{ $fromDate }}">
                        </div>
                        <div class="col-md-2 form-group-modern">
                            <label>{{ ___('To Date') }}</label>
                            <input type="date" name="to" class="form-control form-control-modern" value="{{ $toDate }}">
                        </div>
                        <div class="col-md-2 mb-1 d-flex align-items-end gap-2">
                            <button type="submit" class="btn btn-modern-primary mr-2">
                                <i class="fas fa-search"></i>
                            </button>
                            @if($productId)
                            <button type="button" onclick="window.print()" class="btn btn-light" style="border-radius: 50rem; border: 1px solid var(--glass-border);">
                                <i class="fas fa-print"></i>
                            </button>
                            <a href="{{ route('tenant.reports.inventory-movement.export-pdf', request()->query()) }}" class="btn btn-danger" style="border-radius: 50rem; border: 1px solid var(--glass-border);">
                                <i class="fas fa-file-pdf"></i>
                            </a>
                            <a href="{{ route('tenant.reports.inventory-movement.export-excel', request()->query()) }}" class="btn btn-success" style="border-radius: 50rem; border: 1px solid var(--glass-border);">
                                <i class="fas fa-file-excel"></i>
                            </a>
                            @endif
                        </div>
                    </div>
                </form>
            </div>
        </div>

        @if($productId)
        <div class="card card-modern" id="printable-statement">
            <div class="card-header bg-white">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h5 class="font-weight-bold mb-1">{{ ___('Item Movement Ledger') }} — {{ $products->firstWhere('id', $productId)->name ?? '' }}</h5>
                        <div class="text-muted small">
                            {{ ___('Period:') }} {{ \Carbon\Carbon::parse($fromDate)->format('d/m/Y') }} — {{ \Carbon\Carbon::parse($toDate)->format('d/m/Y') }}
                            @if($warehouseId) | {{ ___('Warehouse:') }} {{ $warehouses->firstWhere('id', $warehouseId)->name ?? '' }} @endif
                        </div>
                    </div>
                    <div class="col-md-4 text-right">
                        @php $finalBalance = $movements->last()->running_balance ?? $openingBalance; @endphp
                        <div class="text-muted small">{{ ___('Closing Stock') }}</div>
                        <div class="h3 font-weight-bold {{ $finalBalance < 0 ? 'text-danger' : 'text-success' }}">
                            {{ number_format($finalBalance, 3) }}
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead style="background: rgba(0,0,0,0.02);">
                            <tr>
                                <th class="border-top-0">{{ ___('Date & Time') }}</th>
                                <th class="border-top-0">{{ ___('Warehouse') }}</th>
                                <th class="border-top-0">{{ ___('Type') }}</th>
                                <th class="border-top-0">{{ ___('Reference') }}</th>
                                <th class="border-top-0 text-right">{{ ___('Qty In') }}</th>
                                <th class="border-top-0 text-right">{{ ___('Qty Out') }}</th>
                                <th class="border-top-0 text-right">{{ ___('Balance') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr style="background: rgba(0,123,255,0.04);">
                                <td>{{ \Carbon\Carbon::parse($fromDate)->format('d/m/Y') }} 00:00</td>
                                <td>—</td>
                                <td class="font-weight-bold text-primary">{{ ___('Opening Balance') }}</td>
                                <td>—</td>
                                <td class="text-right">—</td>
                                <td class="text-right">—</td>
                                <td class="text-right font-weight-bold">{{ number_format($openingBalance, 3) }}</td>
                            </tr>

                            @forelse($movements as $m)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($m->created_at)->format('d/m/Y H:i') }}</td>
                                <td>{{ $m->warehouse?->name }}</td>
                                <td>
                                    @if($m->type === 'opening')
                                        <span class="badge badge-secondary">{{ ___('Opening') }}</span>
                                    @elseif($m->type === 'sales')
                                        <span class="badge badge-info">{{ ___('Sales') }}</span>
                                    @elseif($m->type === 'purchase')
                                        <span class="badge badge-primary">{{ ___('Purchase') }}</span>
                                    @elseif($m->type === 'purchase_return')
                                        <span class="badge badge-warning">{{ ___('Purchase Return') }}</span>
                                    @elseif($m->type === 'sales_return')
                                        <span class="badge badge-danger">{{ ___('Sales Return') }}</span>
                                    @elseif($m->type === 'transfer')
                                        <span class="badge badge-dark">{{ ___('Transfer') }}</span>
                                    @else
                                        <span class="badge badge-light">{{ ucfirst($m->type) }}</span>
                                    @endif
                                </td>
                                <td class="small">{{ $m->notes ?: '-' }}</td>
                                <td class="text-right text-success font-weight-bold">
                                    {{ $m->quantity > 0 ? number_format($m->quantity, 3) : '—' }}
                                </td>
                                <td class="text-right text-danger font-weight-bold">
                                    {{ $m->quantity < 0 ? number_format(abs($m->quantity), 3) : '—' }}
                                </td>
                                <td class="text-right font-weight-bold {{ $m->running_balance < 0 ? 'text-danger' : '' }}">
                                    {{ number_format($m->running_balance, 3) }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">{{ ___('No movement for this product in the selected period.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif

    </div>
</div>
@endsection

@push('styles')
<style>
@media print {
    .no-print { display: none !important; }
    .sidebar-wrapper, .navbar, .breadcrumb, .content-header { display: none !important; }
    .content { margin: 0 !important; padding: 10px !important; }
    .card { border: 1px solid #ddd !important; box-shadow: none !important; border-radius: 0 !important; }
    table { font-size: 11px; }
}
</style>
@endpush
