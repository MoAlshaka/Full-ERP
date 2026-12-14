@extends('tenant.layouts.master')

@section('title', ___('Purchase Orders'))

@section('page_title', ___('Purchase Orders'))
@section('breadcrumb')
    <li class="breadcrumb-item active">{{ ___('Purchase Orders') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        @can('manage purchase orders')
        <!-- Action Button -->
        <div class="d-flex mb-3">
            <a href="{{ route('tenant.purchase-orders.create') }}" class="btn btn-success" style="border-radius: 50rem; padding: 0.75rem 1.5rem;">
                <i class="fas fa-plus"></i> {{ ___('Create New Order') }}
            </a>
        </div>
        @endcan

        <!-- Orders Table -->
        <div class="card card-modern">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead style="background: rgba(0,0,0,0.02);">
                            <tr>
                                <th class="border-top-0">{{ ___('Order #') }}</th>
                                <th class="border-top-0">{{ ___('Supplier') }}</th>
                                <th class="border-top-0">{{ ___('Date') }}</th>
                                <th class="border-top-0">{{ ___('Delivery Date') }}</th>
                                <th class="border-top-0">{{ ___('Total Amount') }}</th>
                                <th class="border-top-0">{{ ___('Status') }}</th>
                                <th class="border-top-0 text-right">{{ ___('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($orders as $order)
                            <tr>
                                <td>
                                    <div class="font-weight-bold">{{ $order->reference_no }}</div>
                                    <small class="text-muted">{{ $order->warehouse->name }}</small>
                                </td>
                                <td>{{ $order->supplier->name }}</td>
                                <td>{{ $order->date->format('Y-m-d') }}</td>
                                <td>{{ $order->delivery_date ? $order->delivery_date->format('Y-m-d') : '-' }}</td>
                                <td><span class="font-weight-bold">{{ number_format($order->total_amount, 2) }}</span></td>
                                <td>
                                    @php
                                        $statusClass = match($order->status) {
                                            'pending' => 'warning',
                                            'partial' => 'info',
                                            'completed' => 'success',
                                            'cancelled' => 'danger',
                                            default => 'secondary'
                                        };
                                    @endphp
                                    <span class="badge badge-soft-{{ $statusClass }} text-uppercase">{{ ___($order->status) }}</span>
                                </td>
                                <td class="text-right">
                                    <div class="btn-group">
                                        <a href="{{ route('tenant.purchase-orders.show', $order->id) }}" class="btn btn-circle btn-circle-info mx-1" title="{{ ___('View') }}">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        @if($order->status === 'pending')
                                        @can('manage purchase orders')
                                        <form action="{{ route('tenant.purchase-orders.destroy', $order->id) }}" method="POST" class="d-inline ml-1">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-circle btn-circle-danger" title="{{ ___('Delete') }}" onclick="return confirm('{{ ___('Are you sure?') }}')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                        @endcan
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">{{ ___('No purchase orders found.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($orders->hasPages())
            <div class="card-footer bg-white border-top-0 d-flex justify-content-center">
                {{ $orders->links('pagination::bootstrap-4') }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
