@extends('tenant.layouts.master')

@section('title', ___('Sales Analysis Report'))
@section('page_title', ___('Sales Analysis'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.reports.sales-analysis') }}">{{ ___('Reports') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Sales Analysis') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">

        {{-- Filter Card --}}
        <div class="card card-modern mb-4 no-print">
            <div class="card-body">
                <form method="GET" action="">
                    <div class="row align-items-end">
                        <div class="col-md-3 form-group-modern">
                            <label>{{ ___('From Date') }}</label>
                            <input type="date" name="from" class="form-control form-control-modern" value="{{ $fromDate }}">
                        </div>
                        <div class="col-md-3 form-group-modern">
                            <label>{{ ___('To Date') }}</label>
                            <input type="date" name="to" class="form-control form-control-modern" value="{{ $toDate }}">
                        </div>
                        <div class="col-md-3 form-group-modern">
                            <label>{{ ___('Group By') }}</label>
                            <select name="group_by" class="form-control form-control-modern select2">
                                <option value="date" {{ $groupBy === 'date' ? 'selected' : '' }}>{{ ___('Date') }}</option>
                                <option value="customer" {{ $groupBy === 'customer' ? 'selected' : '' }}>{{ ___('Customer') }}</option>
                                <option value="delegate" {{ $groupBy === 'delegate' ? 'selected' : '' }}>{{ ___('Sales Delegate') }}</option>
                                <option value="category" {{ $groupBy === 'category' ? 'selected' : '' }}>{{ ___('Product Category') }}</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-1 d-flex align-items-end gap-2">
                            <button type="submit" class="btn btn-modern-primary mr-2">
                                <i class="fas fa-search"></i> {{ ___('Generate') }}
                            </button>
                            <button type="button" onclick="window.print()" class="btn btn-light" style="border-radius: 50rem; border: 1px solid var(--glass-border);">
                                <i class="fas fa-print"></i>
                            </button>
                            <a href="{{ route('tenant.reports.sales-analysis.export-pdf', request()->query()) }}" class="btn btn-danger" style="border-radius: 50rem; border: 1px solid var(--glass-border);">
                                <i class="fas fa-file-pdf"></i>
                            </a>
                            <a href="{{ route('tenant.reports.sales-analysis.export-excel', request()->query()) }}" class="btn btn-success" style="border-radius: 50rem; border: 1px solid var(--glass-border);">
                                <i class="fas fa-file-excel"></i>
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- Charts Section --}}
        <div class="row mb-4 no-print">
            <div class="col-md-8">
                <div class="card card-modern shadow-sm border-0" style="border-radius: 16px;">
                    <div class="card-header bg-white py-3 border-bottom-0">
                        <h5 class="card-title font-weight-bold mb-0 text-primary">
                            <i class="fas fa-chart-line mr-2"></i> {{ ___('Sales Trend') }}
                        </h5>
                    </div>
                    <div class="card-body">
                        <div id="salesChart" style="min-height: 350px;"></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-modern shadow-sm border-0" style="border-radius: 16px;">
                    <div class="card-header bg-white py-3 border-bottom-0">
                        <h5 class="card-title font-weight-bold mb-0 text-primary">
                            <i class="fas fa-chart-pie mr-2"></i> {{ ___('Distribution') }}
                        </h5>
                    </div>
                    <div class="card-body">
                        <div id="distributionChart" style="min-height: 350px;"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Summary Cards --}}
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card card-modern text-center py-4 border-0 shadow-sm" style="border-radius: 16px; background: linear-gradient(135deg, #f0f7ff 0%, #ffffff 100%);">
                    <div class="text-muted small mb-1 font-weight-bold text-uppercase">{{ ___('Total Net Sales') }}</div>
                    <div class="h3 font-weight-bold text-primary">{{ number_format($totalNet, 2) }}</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-modern text-center py-4 border-0 shadow-sm" style="border-radius: 16px; background: linear-gradient(135deg, #fff5f5 0%, #ffffff 100%);">
                    <div class="text-muted small mb-1 font-weight-bold text-uppercase">{{ ___('Total Tax') }}</div>
                    <div class="h3 font-weight-bold text-danger">{{ number_format($totalTax, 2) }}</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-modern text-center py-4 border-0 shadow-sm" style="border-radius: 16px; background: linear-gradient(135deg, #f0fff4 0%, #ffffff 100%);">
                    <div class="text-muted small mb-1 font-weight-bold text-uppercase">{{ ___('Total Gross Sales') }}</div>
                    <div class="h3 font-weight-bold text-success">{{ number_format($totalSales, 2) }}</div>
                </div>
            </div>
        </div>

        {{-- Report Table --}}
        <div class="card card-modern" id="printable">
            <div class="card-header bg-white">
                <h5 class="font-weight-bold mb-0">
                    {{ ___('Sales Summary by') }} {{ ___($groupBy) }}
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead style="background: rgba(0,0,0,0.02);">
                            <tr>
                                <th class="border-top-0">
                                    @if($groupBy === 'date') {{ ___('Date') }}
                                    @elseif($groupBy === 'customer') {{ ___('Customer') }}
                                    @elseif($groupBy === 'delegate') {{ ___('Sales Delegate') }}
                                    @else {{ ___('Category') }}
                                    @endif
                                </th>
                                <th class="border-top-0 text-center">
                                    {{ $groupBy === 'category' ? ___('Qty Sold') : ___('Invoices Count') }}
                                </th>
                                <th class="border-top-0 text-right">{{ ___('Net Sales') }}</th>
                                @if($groupBy !== 'category')
                                <th class="border-top-0 text-right">{{ ___('Tax') }}</th>
                                @endif
                                <th class="border-top-0 text-right font-weight-bold">{{ ___('Total') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($reportData as $row)
                            <tr>
                                <td class="font-weight-bold">{{ $row['label'] }}</td>
                                <td class="text-center"><span class="badge badge-light px-2">{{ $row['count'] }}</span></td>
                                <td class="text-right">{{ number_format($row['net'], 2) }}</td>
                                @if($groupBy !== 'category')
                                <td class="text-right text-muted">{{ number_format($row['tax'], 2) }}</td>
                                @endif
                                <td class="text-right font-weight-bold text-primary">{{ number_format($row['total'], 2) }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">{{ ___('No sales data found.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                        @if(count($reportData) > 0)
                        <tfoot class="font-weight-bold" style="background: rgba(0,0,0,0.03);">
                            <tr>
                                <td class="text-right">{{ ___('Grand Total') }}</td>
                                <td class="text-center">{{ $reportData->sum('count') }}</td>
                                <td class="text-right text-success">{{ number_format($reportData->sum('net'), 2) }}</td>
                                @if($groupBy !== 'category')
                                <td class="text-right text-danger">{{ number_format($reportData->sum('tax'), 2) }}</td>
                                @endif
                                <td class="text-right h5 mb-0 text-primary">{{ number_format($reportData->sum('total'), 2) }}</td>
                            </tr>
                        </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection

@push('styles')
<style>
@media print {
    .no-print { display: none !important; }
    .sidebar-wrapper, .navbar, .breadcrumb, .content-header { display: none !important; }
    .content { margin: 0 !important; padding: 10px !important; }
    .card { border: 1px solid #ddd !important; box-shadow: none !important; border-radius: 0 !important; }
    table { font-size: 12px; }
}
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script>
$(function() {
    const reportData = @json($reportData);
    const groupBy = "{{ $groupBy }}";

    const labels = reportData.map(item => item.label);
    const totals = reportData.map(item => item.total);
    const counts = reportData.map(item => item.count);

    const options = {
        series: [{
            name: "{{ ___('Total Sales') }}",
            type: 'column',
            data: totals
        }, {
            name: groupBy === 'category' ? "{{ ___('Qty Sold') }}" : "{{ ___('Invoices Count') }}",
            type: 'line',
            data: counts
        }],
        chart: {
            height: 350,
            type: 'line',
            toolbar: { show: false },
            fontFamily: 'Inter, sans-serif'
        },
        stroke: {
            width: [0, 4],
            curve: 'smooth'
        },
        colors: ['#007bff', '#28a745'],
        dataLabels: {
            enabled: true,
            enabledOnSeries: [1]
        },
        labels: labels,
        xaxis: {
            type: groupBy === 'date' ? 'category' : 'category'
        },
        yaxis: [{
            title: { text: "{{ ___('Total Sales Amount') }}" },
        }, {
            opposite: true,
            title: { text: groupBy === 'category' ? "{{ ___('Quantity') }}" : "{{ ___('Count') }}" }
        }],
        tooltip: {
            shared: true,
            intersect: false,
            y: {
                formatter: function (y) {
                    if (typeof y !== "undefined") {
                        return y.toFixed(2);
                    }
                    return y;
                }
            }
        },
        legend: {
            position: 'top',
            horizontalAlign: 'center'
        },
        grid: {
            borderColor: '#f1f1f1',
        }
    };

    const chart = new ApexCharts(document.querySelector("#salesChart"), options);
    chart.render();

    // Distribution Chart
    const distOptions = {
        series: totals,
        chart: {
            height: 380,
            type: 'donut',
        },
        labels: labels,
        colors: ['#007bff', '#28a745', '#ffc107', '#dc3545', '#17a2b8', '#6610f2', '#e83e8c'],
        legend: {
            position: 'bottom'
        },
        responsive: [{
            breakpoint: 480,
            options: {
                chart: { width: 200 },
                legend: { position: 'bottom' }
            }
        }],
        plotOptions: {
            pie: {
                donut: {
                    labels: {
                        show: true,
                        total: {
                            show: true,
                            label: "{{ ___('Total') }}",
                            formatter: function (w) {
                                return w.globals.seriesTotals.reduce((a, b) => a + b, 0).toFixed(2)
                            }
                        }
                    }
                }
            }
        }
    };

    const distChart = new ApexCharts(document.querySelector("#distributionChart"), distOptions);
    distChart.render();
});
</script>
@endpush

