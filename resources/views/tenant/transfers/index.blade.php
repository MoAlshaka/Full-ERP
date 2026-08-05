@extends('tenant.layouts.master')

@section('title', ___('Internal Transfers'))

@section('page_title', ___('Internal Transfers'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('Accounting') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Transfers') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="d-flex mb-3">
            <a href="{{ route('tenant.money-transfers.create') }}" class="btn btn-primary" style="border-radius: 50rem; padding: 0.75rem 1.5rem;">
                <i class="fas fa-plus"></i> {{ ___('New Transfer') }}
            </a>
        </div>

        <div class="card card-modern">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>{{ ___('Transfer #') }}</th>
                                <th>{{ ___('Date') }}</th>
                                <th>{{ ___('From (Source)') }}</th>
                                <th>{{ ___('To (Destination)') }}</th>
                                <th>{{ ___('Amount') }}</th>
                                <th>{{ ___('Notes') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($transfers as $t)
                            <tr>
                                <td><span class="font-weight-bold">{{ $t->transfer_no }}</span></td>
                                <td>{{ $t->date }}</td>
                                <td><span class="text-danger"><i class="fas fa-minus-circle mr-1"></i> {{ $t->fromAccount->name }}</span></td>
                                <td><span class="text-success"><i class="fas fa-plus-circle mr-1"></i> {{ $t->toAccount->name }}</span></td>
                                <td><span class="font-weight-bold">{{ number_format($t->amount, 3) }}</span></td>
                                <td class="text-muted small">{{ $t->notes ?? '-' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">{{ ___('No transfers recorded yet.') }}</td>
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
