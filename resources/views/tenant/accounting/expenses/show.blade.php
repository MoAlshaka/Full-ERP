@extends('tenant.layouts.master')

@section('title', ___('Expense Detail') . ' - ' . $expense->reference_number)
@section('page_title', ___('Expense Details'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('Accounting') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('tenant.expenses.index') }}">{{ ___('Expenses') }}</a></li>
    <li class="breadcrumb-item active">{{ $expense->reference_number }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="row mb-3 no-print">
            <div class="col-12 d-flex justify-content-end gap-2">
                <button onclick="window.print()" class="btn btn-light" style="border-radius: 50rem; border: 1px solid var(--glass-border);">
                    <i class="fas fa-print"></i> {{ ___('Print') }}
                </button>
            </div>
        </div>

        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card card-modern p-4" id="printable">
                    <div class="row mb-4">
                        <div class="col-sm-6">
                            <h3 class="font-weight-bold text-danger mb-0">{{ ___('EXPENSE VOUCHER') }}</h3>
                            <div class="text-muted mt-1">{{ $expense->reference_number }}</div>
                        </div>
                        <div class="col-sm-6 text-right">
                            <h5 class="font-weight-bold">{{ tenant('name') }}</h5>
                            <div class="text-muted small">
                                @if(tenant('address')) <div>{{ tenant('address') }}</div> @endif
                                @if(tenant('phone')) <div>{{ tenant('phone') }}</div> @endif
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <table class="table table-bordered mb-4">
                        <tr>
                            <td class="bg-light font-weight-bold" width="30%">{{ ___('Date') }}</td>
                            <td>{{ $expense->date->format('Y-m-d') }}</td>
                        </tr>
                        <tr>
                            <td class="bg-light font-weight-bold">{{ ___('Category') }}</td>
                            <td>{{ $expense->category->name ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="bg-light font-weight-bold">{{ ___('Payment Method') }}</td>
                            <td>{{ $expense->payment_method ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="bg-light font-weight-bold">{{ ___('Recorded By') }}</td>
                            <td>{{ $expense->user->name ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="bg-light font-weight-bold">{{ ___('Amount') }}</td>
                            <td class="text-danger font-weight-bold h5 mb-0">{{ number_format($expense->amount, 2) }}</td>
                        </tr>
                        @if($expense->notes)
                        <tr>
                            <td class="bg-light font-weight-bold">{{ ___('Description / Notes') }}</td>
                            <td>{!! nl2br(e($expense->notes)) !!}</td>
                        </tr>
                        @endif
                    </table>

                    @if($expense->attachment)
                    <div class="no-print mt-4">
                        <h6 class="font-weight-bold"><i class="fas fa-paperclip"></i> {{ ___('Attachment') }}</h6>
                        <a href="{{ Storage::url($expense->attachment) }}" target="_blank" class="btn btn-sm btn-outline-info">
                            <i class="fas fa-external-link-alt"></i> {{ ___('View Attached Receipt/Document') }}
                        </a>
                    </div>
                    @endif
                    
                    <div class="row mt-5 print-only">
                        <div class="col-6 text-center">
                            <div class="text-muted mb-5">{{ ___('Prepared By') }}</div>
                            <div>_______________________</div>
                        </div>
                        <div class="col-6 text-center">
                            <div class="text-muted mb-5">{{ ___('Authorized By') }}</div>
                            <div>_______________________</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.print-only { display: none; }
@media print {
    .no-print { display: none !important; }
    .print-only { display: block !important; }
    .sidebar-wrapper, .navbar, .breadcrumb, .content-header { display: none !important; }
    .content { margin: 0 !important; padding: 0 !important; }
    .card { border: none !important; box-shadow: none !important; border-radius: 0 !important; }
    body { background-color: white !important; }
}
</style>
@endpush
