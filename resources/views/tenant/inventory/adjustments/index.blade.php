@extends('tenant.layouts.master')

@section('title', ___('Stock Adjustments'))
@section('page_title', ___('Stock Adjustments'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.products.index') }}">{{ ___('Inventory') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Stock Adjustments') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="card card-modern">
            <div class="card-header border-0 bg-transparent py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="card-title font-weight-bold mb-0">
                        <i class="fas fa-sliders-h text-primary mr-2"></i> {{ ___('All Adjustments') }}
                    </h5>
                    @can('manage inventory')
                    <a href="{{ route('tenant.adjustments.create') }}" class="btn btn-modern-primary btn-sm">
                        <i class="fas fa-plus"></i> {{ ___('New Adjustment') }}
                    </a>
                    @endcan
                </div>
            </div>
            
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th>#</th>
                                <th>{{ ___('Date') }}</th>
                                <th>{{ ___('Warehouse') }}</th>
                                <th>{{ ___('Product') }}</th>
                                <th class="text-center">{{ ___('Qty') }}</th>
                                <th>{{ ___('Type') }}</th>
                                <th>{{ ___('Notes') }}</th>
                                <th>{{ ___('By') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($adjustments as $adj)
                            <tr>
                                <td>{{ $adj->id }}</td>
                                <td>{{ $adj->created_at->format('Y-m-d H:i') }}</td>
                                <td>{{ $adj->warehouse->name ?? '-' }}</td>
                                <td class="font-weight-bold">{{ $adj->product->name ?? '-' }}</td>
                                <td class="text-center font-weight-bold {{ $adj->quantity > 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $adj->quantity > 0 ? '+' : '' }}{{ number_format($adj->quantity, 2) }}
                                </td>
                                <td>
                                    @if($adj->quantity > 0)
                                        <span class="badge badge-soft-success">{{ ___('Addition') }}</span>
                                    @else
                                        <span class="badge badge-soft-danger">{{ ___('Subtraction') }}</span>
                                    @endif
                                </td>
                                <td class="small">{{ $adj->notes ?? '-' }}</td>
                                <td class="small">{{ $adj->user->name ?? 'System' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">{{ ___('No stock adjustments found.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            
            @if($adjustments->hasPages())
            <div class="card-footer bg-white border-top-0 d-flex justify-content-center">
                {{ $adjustments->links('pagination::bootstrap-4') }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
