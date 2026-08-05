@extends('tenant.layouts.master')

@section('title', ___('Expenses'))
@section('page_title', ___('Expenses'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('Accounting') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Expenses') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <!-- Filters -->
        <div class="card card-modern mb-4 no-print">
            <div class="card-body">
                <form action="{{ route('tenant.expenses.index') }}" method="GET" class="row align-items-end">
                    <div class="col-md-3 form-group-modern mb-3 mb-md-0">
                        <label>{{ ___('Category') }}</label>
                        <select name="category_id" class="form-control form-control-modern select2">
                            <option value="">{{ ___('All Categories') }}</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 form-group-modern mb-3 mb-md-0">
                        <label>{{ ___('From Date') }}</label>
                        <input type="date" name="start_date" class="form-control form-control-modern" value="{{ request('start_date') }}">
                    </div>
                    <div class="col-md-3 form-group-modern mb-3 mb-md-0">
                        <label>{{ ___('To Date') }}</label>
                        <input type="date" name="end_date" class="form-control form-control-modern" value="{{ request('end_date') }}">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-modern-primary w-100">
                            <i class="fas fa-filter"></i> {{ ___('Filter') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card card-modern">
            <div class="card-header border-0 bg-transparent py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="card-title font-weight-bold mb-0">
                        <i class="fas fa-money-bill-wave text-danger mr-2"></i> {{ ___('All Expenses') }}
                    </h5>
                    @can('manage accounting')
                    <a href="{{ route('tenant.expenses.create') }}" class="btn btn-modern-primary btn-sm">
                        <i class="fas fa-plus"></i> {{ ___('Record Expense') }}
                    </a>
                    @endcan
                </div>
            </div>
            
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th>{{ ___('Ref No.') }}</th>
                                <th>{{ ___('Date') }}</th>
                                <th>{{ ___('Category') }}</th>
                                <th class="text-right">{{ ___('Amount') }}</th>
                                <th>{{ ___('Payment Method') }}</th>
                                <th>{{ ___('Recorded By') }}</th>
                                <th class="text-center">{{ ___('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($expenses as $expense)
                            <tr>
                                <td class="font-weight-bold">{{ $expense->reference_number }}</td>
                                <td>{{ $expense->date->format('Y-m-d') }}</td>
                                <td><span class="badge badge-soft-info">{{ $expense->category->name ?? '-' }}</span></td>
                                <td class="text-right text-danger font-weight-bold">{{ number_format($expense->amount, 2) }}</td>
                                <td>{{ $expense->payment_method ?? '-' }}</td>
                                <td>{{ $expense->user->name ?? '-' }}</td>
                                <td class="text-center">
                                    <div class="btn-group">
                                        <a href="{{ route('tenant.expenses.show', $expense) }}" class="btn btn-sm btn-light" title="{{ ___('View Details') }}">
                                            <i class="fas fa-eye text-primary"></i>
                                        </a>
                                        @if($expense->attachment)
                                            <a href="{{ Storage::url($expense->attachment) }}" target="_blank" class="btn btn-sm btn-light" title="{{ ___('View Attachment') }}">
                                                <i class="fas fa-paperclip text-info"></i>
                                            </a>
                                        @endif
                                        @can('manage accounting')
                                            <form action="{{ route('tenant.expenses.destroy', $expense) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ ___('Are you sure?') }}')">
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
                                <td colspan="7" class="text-center text-muted py-4">{{ ___('No expenses found.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-light font-weight-bold">
                            <tr>
                                <td colspan="3" class="text-right">{{ ___('Total Filtered Expenses:') }}</td>
                                <td class="text-right text-danger">{{ number_format($expenses->sum('amount'), 2) }}</td>
                                <td colspan="3"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            
            @if($expenses->hasPages())
            <div class="card-footer bg-white border-top-0 d-flex justify-content-center">
                {{ $expenses->links('pagination::bootstrap-4') }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
