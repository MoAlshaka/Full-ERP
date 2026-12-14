@extends('tenant.layouts.master')

@section('title', ___('General Ledger'))

@section('page_title', ___('General Ledger'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('Accounting') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Ledger') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <!-- Filters -->
        <div class="card card-modern mb-4">
            <div class="card-body">
                <form action="{{ route('tenant.accounting.ledger') }}" method="GET">
                    <div class="row align-items-end">
                        <div class="col-md-4 form-group form-group-modern">
                            <label>{{ ___('Account') }}</label>
                            <select name="account_id" class="form-control form-control-modern select2" required>
                                <option value="">-- {{ ___('Choose Account') }} --</option>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}" {{ request('account_id') == $acc->id ? 'selected' : '' }}>
                                        {{ $acc->code }} - {{ $acc->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 form-group form-group-modern">
                            <label>{{ ___('From Date') }}</label>
                            <input type="date" name="from_date" class="form-control form-control-modern" value="{{ request('from_date', date('Y-m-01')) }}">
                        </div>
                        <div class="col-md-3 form-group form-group-modern">
                            <label>{{ ___('To Date') }}</label>
                            <input type="date" name="to_date" class="form-control form-control-modern" value="{{ request('to_date', date('Y-m-d')) }}">
                        </div>
                        <div class="col-md-2 mb-1">
                            <button type="submit" class="btn btn-modern-primary btn-block">
                                <i class="fas fa-filter mr-1"></i> {{ ___('Filter') }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        @if($selectedAccount)
        <div class="card card-modern">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="card-title font-weight-bold mb-0">
                    {{ $selectedAccount->code }} - {{ $selectedAccount->name }}
                </h5>
                <div class="text-primary h5 font-weight-bold mb-0">
                    {{ ___('Balance:') }} {{ number_format($entries->sum('debit') - $entries->sum('credit'), 3) }}
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th>{{ ___('Date') }}</th>
                                <th>{{ ___('Description') }}</th>
                                <th>{{ ___('Ref #') }}</th>
                                <th class="text-right">{{ ___('Debit') }}</th>
                                <th class="text-right">{{ ___('Credit') }}</th>
                                <th class="text-right">{{ ___('Balance') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $runningBalance = 0; @endphp
                            @forelse($entries as $item)
                                @php $runningBalance += ($item->debit - $item->credit); @endphp
                                <tr>
                                    <td>{{ $item->entry->date }}</td>
                                    <td>{{ $item->description ?? $item->entry->description }}</td>
                                    <td>
                                        <a href="{{ route('tenant.journal.show', $item->journal_entry_id) }}" class="badge badge-soft-primary" title="{{ ___('View Journal Entry') }}">
                                            {{ $item->entry->reference_no ?: ('JE-' . $item->journal_entry_id) }}
                                        </a>
                                    </td>
                                    <td class="text-right text-success">{{ $item->debit > 0 ? number_format($item->debit, 3) : '-' }}</td>
                                    <td class="text-right text-danger">{{ $item->credit > 0 ? number_format($item->credit, 3) : '-' }}</td>
                                    <td class="text-right font-weight-bold">{{ number_format($runningBalance, 3) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">{{ ___('No movements found for this period.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @else
        <div class="alert alert-info text-center shadow-sm" style="border-radius: var(--radius-lg);">
            <i class="fas fa-info-circle mr-2"></i> {{ ___('Please select an account to view its ledger.') }}
        </div>
        @endif
    </div>
</div>
@endsection
