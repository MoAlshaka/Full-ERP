@extends('tenant.layouts.master')

@section('title', ___('Inventory Ledger') . ' - ' . $product->name)

@section('page_title', ___('Inventory Ledger'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.inventory.index') }}">{{ ___('Inventory') }}</a></li>
    <li class="breadcrumb-item active">{{ $product->name }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <!-- Product Quick Info -->
        <div class="row">
            <div class="col-md-12">
                <div class="card card-modern mb-4" style="background: linear-gradient(135deg, var(--primary-color) 0%, #4facfe 100%); color: white;">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h3 class="mb-1 font-weight-bold">{{ $product->name }}</h3>
                                <p class="mb-0 opacity-8">SKU: {{ $product->sku }} | {{ ___('Barcode') }}: {{ $product->barcode ?? '-' }}</p>
                            </div>
                            <div class="col-md-4 text-right">
                                <div class="text-uppercase small opacity-8">{{ ___('Total Available') }}</div>
                                <div class="h2 font-weight-bold mb-0">{{ number_format($movements->sum('quantity'), 2) }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card card-modern mb-4">
            <div class="card-body">
                <form action="{{ route('tenant.inventory.ledger', $product->id) }}" method="GET">
                    <div class="row align-items-end">
                        <div class="col-md-6 form-group-modern">
                            <label>{{ ___('Filter by Warehouse') }}</label>
                            <select name="warehouse_id" class="form-control form-control-modern select2">
                                <option value="">{{ ___('All Warehouses') }}</option>
                                @foreach($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}" {{ request('warehouse_id') == $warehouse->id ? 'selected' : '' }}>{{ $warehouse->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-1 d-flex">
                            <button type="submit" class="btn btn-modern-primary ml-2">
                                <i class="fas fa-filter"></i> {{ ___('Filter') }}
                            </button>
                            <a href="{{ route('tenant.inventory.ledger', $product->id) }}" class="btn btn-light ml-2" title="{{ ___('Reset') }}" style="border-radius: 50%; width: 44px; height: 44px; display: flex; align-items: center; justify-content: center; border: 1px solid var(--glass-border);">
                                <i class="fas fa-sync-alt text-muted"></i>
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Ledger Table -->
        <div class="card card-modern">
            <div class="card-header bg-white border-bottom-0">
                <h5 class="card-title font-weight-bold">{{ ___('Movement History') }}</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead style="background: rgba(0,0,0,0.02);">
                            <tr>
                                <th class="border-top-0">{{ ___('Date') }}</th>
                                <th class="border-top-0">{{ ___('Warehouse') }}</th>
                                <th class="border-top-0">{{ ___('Type') }}</th>
                                <th class="border-top-0">{{ ___('Quantity') }}</th>
                                <th class="border-top-0">{{ ___('User') }}</th>
                                <th class="border-top-0">{{ ___('Notes') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($movements as $movement)
                            <tr>
                                <td>{{ $movement->created_at->format('Y-m-d H:i') }}</td>
                                <td><span class="badge badge-soft-info">{{ $movement->warehouse->name }}</span></td>
                                <td>
                                    @php
                                        $typeClass = match($movement->type) {
                                            'opening' => 'primary',
                                            'adjustment' => 'warning',
                                            'sales' => 'danger',
                                            'purchase' => 'success',
                                            'transfer' => 'info',
                                            default => 'secondary'
                                        };
                                    @endphp
                                    <span class="badge badge-soft-{{ $typeClass }} text-uppercase">{{ ___($movement->type) }}</span>
                                </td>
                                <td>
                                    <span class="font-weight-bold {{ $movement->quantity > 0 ? 'text-success' : 'text-danger' }}">
                                        {{ $movement->quantity > 0 ? '+' : '' }}{{ number_format($movement->quantity, 2) }}
                                    </span>
                                </td>
                                <td>{{ $movement->user->name ?? '-' }}</td>
                                <td><small class="text-muted">{{ $movement->notes ?? '-' }}</small></td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">{{ ___('No movements found.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($movements->hasPages())
            <div class="card-footer bg-white border-top-0 d-flex justify-content-center">
                {{ $movements->links('pagination::bootstrap-4') }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
