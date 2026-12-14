@extends('tenant.layouts.master')

@section('title', ___('Tenant Dashboard'))

@push('styles')
<style>
    .glass-card {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 20px;
        box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.07);
        transition: all 0.3s ease;
    }
    .glass-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 12px 40px 0 rgba(31, 38, 135, 0.12);
    }
    .stat-icon {
        width: 54px;
        height: 54px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        margin-bottom: 15px;
    }
    .bg-gradient-blue { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
    .bg-gradient-green { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); color: white; }
    .bg-gradient-orange { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; }
    .bg-gradient-cyan { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; }
</style>
@endpush

@section('page_title', ___('Executive Dashboard'))

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        @can('view reports')
        <!-- Modern Stats Row (Executive Financial Overview — requires view reports) -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="card glass-card mb-4 border-0">
                    <div class="card-body p-4">
                        <div class="stat-icon bg-gradient-green shadow-sm">
                            <i class="fas fa-wallet"></i>
                        </div>
                        <h6 class="text-muted small font-weight-bold text-uppercase mb-1">{{ ___('Monthly Revenue') }}</h6>
                        <h3 class="font-weight-bold mb-0">{{ number_format($totalSales, 2) }}</h3>
                        <div class="mt-2 x-small text-success">
                            <i class="fas fa-arrow-up"></i> 12% <span class="text-muted">{{ ___('vs last month') }}</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="card glass-card mb-4 border-0">
                    <div class="card-body p-4">
                        <div class="stat-icon bg-gradient-orange shadow-sm">
                            <i class="fas fa-box-open"></i>
                        </div>
                        <h6 class="text-muted small font-weight-bold text-uppercase mb-1">{{ ___('Monthly Spend') }}</h6>
                        <h3 class="font-weight-bold mb-0">{{ number_format($totalPurchases, 2) }}</h3>
                        <div class="mt-2 x-small text-danger">
                            <i class="fas fa-arrow-up"></i> 5% <span class="text-muted">{{ ___('vs last month') }}</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="card glass-card mb-4 border-0">
                    <div class="card-body p-4">
                        <div class="stat-icon bg-gradient-blue shadow-sm">
                            <i class="fas fa-user-friends"></i>
                        </div>
                        <h6 class="text-muted small font-weight-bold text-uppercase mb-1">{{ ___('Sales Leads') }}</h6>
                        <h3 class="font-weight-bold mb-0">{{ $activeLeads }}</h3>
                        <div class="mt-2 x-small text-info">
                            <i class="fas fa-info-circle"></i> <span class="text-muted">{{ ___('Waiting for follow-up') }}</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="card glass-card mb-4 border-0">
                    <div class="card-body p-4">
                        <div class="stat-icon bg-gradient-cyan shadow-sm">
                            <i class="fas fa-tasks"></i>
                        </div>
                        <h6 class="text-muted small font-weight-bold text-uppercase mb-1">{{ ___('Active Orders') }}</h6>
                        <h3 class="font-weight-bold mb-0">{{ $productionCount }}</h3>
                        <div class="mt-2 x-small text-primary">
                            <i class="fas fa-sync"></i> <span class="text-muted">{{ ___('In production line') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Main Chart: Sales vs Purchases -->
            <div class="col-lg-8">
                <div class="card glass-card shadow-sm mb-4 border-0">
                    <div class="card-header border-0 bg-transparent py-3 d-flex justify-content-between align-items-center">
                        <h5 class="card-title font-weight-bold mb-0"><i class="fas fa-chart-area mr-2 text-primary"></i> {{ ___('Business Performance') }}</h5>
                        <div class="badge badge-soft-primary px-3 py-2">{{ ___('Last 6 Months') }}</div>
                    </div>
                    <div class="card-body">
                        <div id="performanceChart" style="min-height: 350px;"></div>
                    </div>
                </div>
            </div>
            
            <!-- Side Activity -->
            <div class="col-lg-4">
                <div class="card glass-card shadow-sm mb-4 border-0">
                    <div class="card-header border-0 bg-transparent py-3">
                        <h5 class="card-title font-weight-bold mb-0"><i class="fas fa-bolt mr-2 text-warning"></i> {{ ___('Recent Activity') }}</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="px-4 pb-4">
                            <div class="activity-feed">
                                @foreach($recentLogs as $log)
                                <div class="activity-item pb-3 border-left pl-4 position-relative">
                                    <div class="activity-dot position-absolute" style="left: -6px; top: 0; width: 12px; height: 12px; background: #007bff; border-radius: 50%; border: 2px solid #fff;"></div>
                                    <div class="small font-weight-bold text-dark">{{ $log->user->name ?? ___('System') }}</div>
                                    <div class="small text-muted">{{ ___($log->action) }} {{ ___(class_basename($log->model_type)) }}</div>
                                    <div class="x-small text-secondary"><i class="far fa-clock mr-1"></i> {{ $log->created_at->diffForHumans() }}</div>
                                </div>
                                @endforeach
                            </div>
                            <a href="#" class="btn btn-light btn-block btn-sm mt-3 text-muted font-weight-bold" style="border-radius: 10px;">{{ ___('View All Logs') }}</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Chart 2: Distribution -->
            <div class="col-lg-4">
                <div class="card glass-card shadow-sm mb-4 border-0">
                    <div class="card-header border-0 bg-transparent py-3">
                        <h5 class="card-title font-weight-bold mb-0"><i class="fas fa-chart-pie mr-2 text-info"></i> {{ ___('Operations Mix') }}</h5>
                    </div>
                    <div class="card-body">
                        <div id="operationsChart" style="min-height: 250px;"></div>
                    </div>
                </div>
            </div>
            
            <!-- Top Products -->
            <div class="col-lg-4">
                <div class="card glass-card shadow-sm mb-4 border-0 overflow-hidden">
                    <div class="card-header border-0 bg-transparent py-3">
                        <h5 class="card-title font-weight-bold mb-0"><i class="fas fa-trophy mr-2 text-warning"></i> {{ ___('Top Products') }}</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <tbody class="small">
                                    @foreach($topProducts as $tp)
                                    <tr>
                                        <td class="pl-4 border-0">
                                            <div class="font-weight-bold">{{ $tp->name }}</div>
                                            <div class="x-small text-muted">{{ number_format($tp->total_qty, 0) }} {{ ___('sold') }}</div>
                                        </td>
                                        <td class="text-right pr-4 border-0 font-weight-bold text-success">{{ number_format($tp->total_sales, 2) }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Low Stock Alerts -->
            <div class="col-lg-4">
                <div class="card glass-card shadow-sm mb-4 border-0 overflow-hidden">
                    <div class="card-header border-0 bg-transparent py-3">
                        <h5 class="card-title font-weight-bold mb-0 text-danger"><i class="fas fa-bell mr-2"></i> {{ ___('Low Stock Alerts') }}</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="px-4 pb-1">
                            @forelse($lowStockProducts as $product)
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <div class="font-weight-bold small">{{ $product->name }}</div>
                                    <div class="x-small text-muted">{{ ___('Alert at:') }} {{ number_format($product->reorder_level, 0) }}</div>
                                </div>
                                <span class="badge badge-soft-danger px-2 py-1">{{ number_format($product->total_stock, 0) }}</span>
                            </div>
                            @empty
                            <div class="text-center py-4 text-muted small">
                                <i class="fas fa-check-circle text-success mb-2 d-block" style="font-size: 24px;"></i>
                                {{ ___('Stock levels are healthy.') }}
                            </div>
                            @endforelse
                        </div>
                        <a href="{{ route('tenant.products.index') }}" class="btn btn-light btn-block btn-sm mt-2 text-primary font-weight-bold border-0">{{ ___('Manage Stock') }}</a>
                    </div>
                </div>
            </div>
        </div>
        @else
        <!-- Role-Restricted Operational Dashboard (no company-wide financial metrics exposed) -->
        <div class="row">
            <div class="col-12">
                <div class="card glass-card mb-4 border-0">
                    <div class="card-body p-4">
                        <h4 class="font-weight-bold mb-2">{{ ___('Welcome back') }}, {{ auth()->user()->name }}</h4>
                        <p class="text-muted mb-3">{{ ___('Use the shortcuts below or the sidebar menu to access your authorized modules.') }}</p>
                        <div class="d-flex flex-wrap gap-2">
                            @can('view sales')
                                <a href="{{ route('tenant.sales.index') }}" class="btn btn-primary mr-2 mb-2" style="border-radius: 50rem;">
                                    <i class="fas fa-file-invoice mr-1"></i> {{ ___('Sales Invoices') }}
                                </a>
                            @endcan
                            @can('manage pos')
                                <a href="{{ route('tenant.pos.index') }}" class="btn btn-success mr-2 mb-2" style="border-radius: 50rem;">
                                    <i class="fas fa-tv mr-1"></i> {{ ___('POS (Terminal)') }}
                                </a>
                            @endcan
                            @can('view inventory')
                                <a href="{{ route('tenant.inventory.index') }}" class="btn btn-info mr-2 mb-2" style="border-radius: 50rem;">
                                    <i class="fas fa-cubes mr-1"></i> {{ ___('Stock Management') }}
                                </a>
                                <a href="{{ route('tenant.products.index') }}" class="btn btn-secondary mr-2 mb-2" style="border-radius: 50rem;">
                                    <i class="fas fa-box mr-1"></i> {{ ___('Products') }}
                                </a>
                            @endcan
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endcan
    </div>
</div>
@endsection

@push('scripts')
@can('view reports')
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script>
$(function() {
    // 1. Performance Chart (Sales vs Purchases)
    const perfOptions = {
        series: [{
            name: "{{ ___('Sales') }}",
            data: @json($salesData)
        }, {
            name: "{{ ___('Purchases') }}",
            data: @json($purchasesData)
        }],
        chart: {
            type: 'area',
            height: 350,
            toolbar: { show: false },
            zoom: { enabled: false },
            fontFamily: 'Inter, sans-serif'
        },
        colors: ['#38ef7d', '#f5576c'],
        dataLabels: { enabled: false },
        stroke: { curve: 'smooth', width: 3 },
        fill: {
            type: 'gradient',
            gradient: {
                shadeIntensity: 1,
                opacityFrom: 0.45,
                opacityTo: 0.05,
                stops: [20, 100]
            }
        },
        xaxis: {
            categories: @json($months),
            axisBorder: { show: false },
            axisTicks: { show: false }
        },
        yaxis: {
            labels: {
                formatter: function (val) {
                    return val.toLocaleString() + " {{ tenantCurrency() }}";
                }
            }
        },
        legend: { position: 'top', horizontalAlign: 'right' },
        grid: { borderColor: '#f1f1f1', strokeDashArray: 4 }
    };

    const perfChart = new ApexCharts(document.querySelector("#performanceChart"), perfOptions);
    perfChart.render();

    // 2. Operations Mix Chart
    const opOptions = {
        series: [{{ $totalSales > 0 ? 30 : 0 }}, {{ $activeLeads }}, {{ $totalEmployees }}, {{ $productionCount }}],
        chart: {
            type: 'donut',
            height: 300,
            fontFamily: 'Inter, sans-serif'
        },
        labels: ["{{ ___('Invoices') }}", "{{ ___('Leads') }}", "{{ ___('Employees') }}", "{{ ___('Production') }}"],
        colors: ['#38ef7d', '#4facfe', '#764ba2', '#ffc107'],
        legend: { position: 'bottom' },
        plotOptions: {
            pie: {
                donut: {
                    size: '75%',
                    labels: {
                        show: true,
                        total: {
                            show: true,
                            label: "{{ ___('Total') }}",
                            formatter: function (w) {
                                return w.globals.seriesTotals.reduce((a, b) => a + b, 0)
                            }
                        }
                    }
                }
            }
        },
        stroke: { show: false }
    };

    const opChart = new ApexCharts(document.querySelector("#operationsChart"), opOptions);
    opChart.render();
});
</script>
@endcan
@endpush
