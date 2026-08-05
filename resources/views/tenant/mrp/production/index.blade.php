@extends('tenant.layouts.master')

@section('title', ___('Production Orders'))

@section('page_title', ___('Manufacturing Orders'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('Manufacturing') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Production') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="mb-4">
            <a href="{{ route('tenant.mrp.production.create') }}" class="btn btn-modern-primary shadow-sm">
                <i class="fas fa-plus mr-1"></i> {{ ___('New Production Order') }}
            </a>
        </div>

        <div class="card card-modern">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>{{ ___('Order #') }}</th>
                                <th>{{ ___('Product') }}</th>
                                <th>{{ ___('Quantity') }}</th>
                                <th>{{ ___('Total Cost') }}</th>
                                <th>{{ ___('Status') }}</th>
                                <th class="text-right">{{ ___('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($orders as $order)
                            <tr>
                                <td><span class="font-weight-bold">{{ $order->order_no }}</span></td>
                                <td>{{ $order->product->name }}</td>
                                <td>{{ number_format($order->quantity, 2) }}</td>
                                <td>
                                    @if($order->status == 'completed')
                                        <span class="text-primary font-weight-bold">{{ number_format($order->total_cost, 3) }}</span>
                                    @else
                                        <span class="text-muted italic">---</span>
                                    @endif
                                </td>
                                <td>
                                    @if($order->status == 'completed')
                                        <span class="badge badge-soft-success px-3 py-1">{{ ___('COMPLETED') }}</span>
                                    @else
                                        <span class="badge badge-soft-warning px-3 py-1">{{ ___('PENDING') }}</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if($order->status == 'pending')
                                        @can('manage production')
                                        <form action="{{ route('tenant.mrp.production.complete', $order->id) }}" method="POST" style="display:inline-block">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-primary px-3 shadow-sm">
                                                <i class="fas fa-check-circle mr-1"></i> {{ ___('Complete & Post') }}
                                            </button>
                                        </form>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">{{ ___('No production orders yet.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-3 d-flex justify-content-center">
                    {{ $orders->links('pagination::bootstrap-4') }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
