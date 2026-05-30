@extends('tenant.layouts.master')

@section('title', ___('Purchase Returns'))

@section('page_title', ___('Purchase Returns'))
@section('breadcrumb')
    <li class="breadcrumb-item active">{{ ___('Purchase Returns') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <!-- Action Button -->
        <div class="d-flex mb-3">
            <a href="{{ route('tenant.purchase-returns.create') }}" class="btn btn-warning" style="border-radius: 50rem; padding: 0.75rem 1.5rem; color: #fff;">
                <i class="fas fa-undo"></i> {{ ___('Create New Return') }}
            </a>
        </div>

        <!-- List Table -->
        <div class="card card-modern">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead style="background: rgba(0,0,0,0.02);">
                            <tr>
                                <th class="border-top-0">{{ ___('Return #') }}</th>
                                <th class="border-top-0">{{ ___('Supplier') }}</th>
                                <th class="border-top-0">{{ ___('Date') }}</th>
                                <th class="border-top-0">{{ ___('Warehouse') }}</th>
                                <th class="border-top-0">{{ ___('Total Refund') }}</th>
                                <th class="border-top-0">{{ ___('Status') }}</th>
                                <th class="border-top-0 text-right">{{ ___('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($returns as $return)
                            <tr>
                                <td><span class="font-weight-bold">{{ $return->return_no }}</span></td>
                                <td>{{ $return->supplier->name }}</td>
                                <td>{{ $return->date }}</td>
                                <td>{{ $return->warehouse->name }}</td>
                                <td><span class="text-danger font-weight-bold">{{ number_format($return->total_amount, 2) }}</span></td>
                                <td><span class="badge badge-soft-success">{{ ___($return->status) }}</span></td>
                                <td class="text-right">
                                    <a href="{{ route('tenant.purchase-returns.show', $return->id) }}" class="btn btn-circle btn-circle-info" title="{{ ___('View') }}">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">{{ ___('No returns found.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($returns->hasPages())
            <div class="card-footer bg-white border-top-0 d-flex justify-content-center">
                {{ $returns->links('pagination::bootstrap-4') }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
