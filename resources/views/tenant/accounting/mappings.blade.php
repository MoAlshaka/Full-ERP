@extends('tenant.layouts.master')

@section('title', ___('Account Mappings'))
@section('page_title', ___('Account Mappings'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.accounting.coa') }}">{{ ___('Accounting') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Account Mappings') }}</li>
@endsection

@section('content')
@php
    $keyLabels = [
        'revenue' => 'إيرادات المبيعات (Revenue)',
        'ar' => 'حسابات العملاء (Accounts Receivable)',
        'ap' => 'حسابات الموردين (Accounts Payable)',
        'cash' => 'الصندوق / الخزينة (Cash)',
        'bank' => 'البنك (Bank)',
        'vat_output' => 'ضريبة المخرجات المستحقة (VAT Output)',
        'vat_input' => 'ضريبة المدخلات القابلة للاسترداد (VAT Input)',
        'inventory' => 'مخزون البضاعة (Inventory)',
        'cogs' => 'تكلفة البضاعة المباعة (COGS)',
        'inventory_adjustment' => 'تسويات وفروقات المخزون (Inventory Adjustment)',
        'expense_default' => 'المصروفات الافتراضية (Default Expense)',
        'labor_absorption' => 'أجور وعمالة التصنيع (Labor Absorption)',
        'inventory_wip' => 'الإنتاج تحت التشغيل (WIP)',
        'inventory_raw' => 'مخزون المواد الخام (Raw Materials)',
        'inventory_finished' => 'مخزون الإنتاج التام (Finished Goods)',
        'retained_earnings' => 'الأرباح المرحلة (Retained Earnings)',
        'fixed_asset_cost' => 'تكلفة الأصول الثابتة (Fixed Asset Cost)',
        'accumulated_depreciation' => 'مجمع الإهلاك (Accumulated Depreciation)',
        'depreciation_expense' => 'مصروف الإهلاك (Depreciation Expense)',
        'asset_disposal_gain' => 'أرباح استبعاد الأصول (Asset Disposal Gain)',
        'asset_disposal_loss' => 'خسائر استبعاد الأصول (Asset Disposal Loss)',
        'salary_expense' => 'مصروف الرواتب والأجور (Salary Expense)',
    ];
@endphp

<div class="content animate-fade-in">
    <div class="container-fluid">
        @can('manage accounting')
        <div class="d-flex justify-content-end mb-3">
            <form action="{{ route('tenant.accounting.mappings.install-defaults') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-outline-primary" style="border-radius: 50rem;">
                    <i class="fas fa-magic mr-1"></i> {{ ___('Restore defaults where no ledger history exists') }}
                </button>
            </form>
        </div>
        @endcan

        @php $skippedMappings = session('mappings_skipped', []); @endphp
        @if(!empty($skippedMappings))
        <div class="alert alert-info mb-3" id="mappings-skipped-panel">
            <h6 class="font-weight-bold mb-2">
                <i class="fas fa-info-circle mr-1"></i>
                {{ ___('These keys kept their current account because it already has postings:') }}
            </h6>
            <ul class="mb-0">
                @foreach($skippedMappings as $skipped)
                    <li>
                        <code>{{ $skipped['key'] }}</code> —
                        {{ ___('Kept account:') }} <strong>{{ $skipped['account_code'] }}</strong>
                        ({{ ___('Default:') }} {{ $skipped['target_code'] }})
                    </li>
                @endforeach
            </ul>
        </div>
        @endif

        <div class="card card-modern">
            <div class="card-header bg-white">
                <h5 class="card-title font-weight-bold mb-1">{{ ___('Automatic Posting Account Mappings') }}</h5>
                <p class="text-muted small mb-0">
                    {{ ___('Restoring defaults updates every key that has no posted history, and leaves keys with existing postings untouched so balances are never split across two accounts.') }}
                </p>
            </div>
            <div class="card-body">
                <form action="{{ route('tenant.accounting.mappings.update') }}" method="POST">
                    @csrf
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="bg-light">
                                <tr>
                                    <th style="width: 220px;">{{ ___('Key') }}</th>
                                    <th>{{ ___('Description') }}</th>
                                    <th style="width: 380px;">{{ ___('Mapped Account') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($keys as $key)
                                    @php $current = $mappings->get($key); @endphp
                                    <tr>
                                        <td><code>{{ $key }}</code></td>
                                        <td>{{ $keyLabels[$key] ?? $key }}</td>
                                        <td>
                                            @can('manage accounting')
                                                <select name="mappings[{{ $key }}]" class="form-control" style="height: auto; min-height: 40px; padding: 0.45rem 0.75rem; color: #212529; background-color: #ffffff; border-radius: 8px;">
                                                    <option value="">-- {{ ___('Select Account') }} --</option>
                                                    @foreach($accounts as $acc)
                                                        <option value="{{ $acc->id }}" {{ $current && (int)$current->account_id === (int)$acc->id ? 'selected' : '' }}>
                                                            {{ $acc->code }} - {{ $acc->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <span class="badge badge-soft-primary px-2 py-1">
                                                    {{ $current && $current->account ? ($current->account->code . ' - ' . $current->account->name) : '-' }}
                                                </span>
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @can('manage accounting')
                    <div class="text-right mt-3">
                        <button type="submit" class="btn btn-primary px-4" style="border-radius: 50rem;">
                            <i class="fas fa-save mr-1"></i> {{ ___('Save Mappings') }}
                        </button>
                    </div>
                    @endcan
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
