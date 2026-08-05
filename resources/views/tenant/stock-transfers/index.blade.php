@extends('tenant.layouts.master')

@section('title', ___('Stock Transfers'))

@section('page_title', ___('Stock Transfers'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('Inventory') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Stock Transfers') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="card card-modern">
            <div class="card-header">
                <h3 class="card-title">{{ ___('Stock Transfers History') }}</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>{{ ___('Date') }}</th>
                                <th>{{ ___('From Warehouse') }}</th>
                                <th>{{ ___('To Warehouse') }}</th>
                                <th>{{ ___('Items') }}</th>
                                <th>{{ ___('Status') }}</th>
                                <th>{{ ___('Notes') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($transfers as $transfer)
                            <tr>
                                <td>{{ $transfer->date }}</td>
                                <td><span class="text-danger"><i class="fas fa-minus-circle mr-1"></i> {{ $transfer->fromWarehouse->name }}</span></td>
                                <td><span class="text-success"><i class="fas fa-plus-circle mr-1"></i> {{ $transfer->toWarehouse->name }}</span></td>
                                <td>
                                    <ul class="list-unstyled mb-0">
                                        @foreach($transfer->items as $item)
                                        <li>{{ $item->product->name }}: {{ $item->quantity }}</li>
                                        @endforeach
                                    </ul>
                                </td>
                                <td>
                                    <span class="badge badge-success">{{ $transfer->status }}</span>
                                </td>
                                <td class="text-muted small">{{ $transfer->notes ?? '-' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">{{ ___('No stock transfers recorded yet.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($transfers->hasPages())
            <div class="card-footer bg-white border-top-0 d-flex justify-content-center">
                {{ $transfers->links('pagination::bootstrap-4') }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
