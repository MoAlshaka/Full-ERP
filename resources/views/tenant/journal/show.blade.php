@extends('tenant.layouts.master')

@section('title', ___('Journal Entry') . ' #' . $journal->id)
@section('page_title', ___('Journal Entry Details'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.journal.index') }}">{{ ___('Journal Entries') }}</a></li>
    <li class="breadcrumb-item active">#{{ $journal->id }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="card card-modern">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="font-weight-bold mb-1">{{ ___('Journal Entry') }} <span class="text-primary">#{{ $journal->id }}</span></h5>
                    <small class="text-muted">{{ ___('Posted by') }}: {{ $journal->user?->name ?? '-' }}</small>
                </div>
                <div>
                    <button onclick="window.print()" class="btn btn-light mr-2" style="border-radius: 50rem; border: 1px solid var(--glass-border);">
                        <i class="fas fa-print mr-1"></i> {{ ___('Print') }}
                    </button>
                    <a href="{{ route('tenant.journal.index') }}" class="btn btn-light" style="border-radius: 50rem;">
                        <i class="fas fa-arrow-left mr-1"></i> {{ ___('Back') }}
                    </a>
                </div>
            </div>
            <div class="card-body">
                <!-- Header Info -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="text-muted small">{{ ___('Date') }}</div>
                        <div class="font-weight-bold">{{ \Carbon\Carbon::parse($journal->date)->format('d/m/Y') }}</div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted small">{{ ___('Reference No.') }}</div>
                        <div class="font-weight-bold">{{ $journal->reference_no ?: '-' }}</div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted small">{{ ___('Type') }}</div>
                        <div>
                            @if($journal->type === 'manual')
                                <span class="badge badge-soft-warning px-2">{{ ___('Manual') }}</span>
                            @else
                                <span class="badge badge-soft-info px-2">{{ ___('Automatic') }}</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="mb-4 p-3" style="background: rgba(0,0,0,0.02); border-radius: var(--radius-md);">
                    <strong>{{ ___('Description') }}:</strong> {{ $journal->description }}
                </div>

                <!-- Lines Table -->
                <div class="table-responsive">
                    <table class="table table-bordered mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th>{{ ___('Account Code') }}</th>
                                <th>{{ ___('Account Name') }}</th>
                                <th>{{ ___('Cost Center') }}</th>
                                <th>{{ ___('Memo') }}</th>
                                <th class="text-right">{{ ___('Debit') }}</th>
                                <th class="text-right">{{ ___('Credit') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($journal->items as $item)
                            <tr>
                                <td class="font-weight-bold text-muted">{{ $item->account?->code }}</td>
                                <td>{{ $item->account?->name }}</td>
                                <td>
                                    @if($item->costCenter)
                                        <span class="badge badge-light">{{ $item->costCenter->name }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-muted small">{{ $item->description ?: '-' }}</td>
                                <td class="text-right font-weight-bold text-success">
                                    {{ $item->debit > 0 ? number_format($item->debit, 2) : '-' }}
                                </td>
                                <td class="text-right font-weight-bold text-primary">
                                    {{ $item->credit > 0 ? number_format($item->credit, 2) : '-' }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="font-weight-bold">
                            <tr style="background: rgba(0,0,0,0.03);">
                                <td colspan="4" class="text-right">{{ ___('Total') }}</td>
                                <td class="text-right text-success">{{ number_format($journal->items->sum('debit'), 2) }}</td>
                                <td class="text-right text-primary">{{ number_format($journal->items->sum('credit'), 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
