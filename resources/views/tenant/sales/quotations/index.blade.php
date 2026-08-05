@extends('tenant.layouts.master')

@section('title', ___('Quotations'))
@section('page_title', ___('Quotations'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.sales.index') }}">{{ ___('Sales') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Quotations') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="card card-modern">
            <div class="card-header border-0 bg-transparent py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="card-title font-weight-bold mb-0">
                        <i class="fas fa-file-invoice text-primary mr-2"></i> {{ ___('All Quotations') }}
                    </h5>
                    @can('manage sales')
                    <a href="{{ route('tenant.quotations.create') }}" class="btn btn-modern-primary btn-sm">
                        <i class="fas fa-plus"></i> {{ ___('Create Quotation') }}
                    </a>
                    @endcan
                </div>
            </div>
            
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th>{{ ___('Reference') }}</th>
                                <th>{{ ___('Date') }}</th>
                                <th>{{ ___('Customer') }}</th>
                                <th class="text-right">{{ ___('Total Amount') }}</th>
                                <th class="text-center">{{ ___('Status') }}</th>
                                <th class="text-center">{{ ___('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($quotations as $quotation)
                            <tr>
                                <td class="font-weight-bold">{{ $quotation->reference_number }}</td>
                                <td>{{ $quotation->date->format('Y-m-d') }}</td>
                                <td>{{ $quotation->customer->name ?? '-' }}</td>
                                <td class="text-right font-weight-bold">{{ number_format($quotation->total_amount, 2) }}</td>
                                <td class="text-center">
                                    @if($quotation->status === 'draft')
                                        <span class="badge badge-secondary">{{ ___('Draft') }}</span>
                                    @elseif($quotation->status === 'sent')
                                        <span class="badge badge-primary">{{ ___('Sent') }}</span>
                                    @elseif($quotation->status === 'accepted')
                                        <span class="badge badge-success">{{ ___('Accepted') }}</span>
                                    @elseif($quotation->status === 'rejected')
                                        <span class="badge badge-danger">{{ ___('Rejected') }}</span>
                                    @elseif($quotation->status === 'converted')
                                        <span class="badge badge-info">{{ ___('Converted') }}</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="btn-group">
                                        <a href="{{ route('tenant.quotations.show', $quotation) }}" class="btn btn-sm btn-light" title="{{ ___('View') }}">
                                            <i class="fas fa-eye text-primary"></i>
                                        </a>
                                        @can('edit quotations')
                                            <a href="{{ route('tenant.quotations.edit', $quotation) }}" class="btn btn-sm btn-light" title="{{ ___('Edit') }}">
                                                <i class="fas fa-edit text-warning"></i>
                                            </a>
                                        @endcan
                                        @can('delete quotations')
                                            <form action="{{ route('tenant.quotations.destroy', $quotation) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ ___('Are you sure?') }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-light" title="{{ ___('Delete') }}">
                                                    <i class="fas fa-trash text-danger"></i>
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">{{ ___('No quotations found.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            
            @if($quotations->hasPages())
            <div class="card-footer bg-white border-top-0 d-flex justify-content-center">
                {{ $quotations->links('pagination::bootstrap-4') }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
