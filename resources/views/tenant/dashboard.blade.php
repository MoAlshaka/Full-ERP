@extends('tenant.layouts.master')

@section('title', ___('Tenant Dashboard'))

@push('styles')
<style>
    .info-card {
        border: none;
        border-radius: 15px;
        transition: transform 0.3s;
        overflow: hidden;
    }
    .info-card:hover { transform: translateY(-5px); }
    .icon-box {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
    }
    .activity-feed {
        list-style: none;
        padding-left: 20px;
        border-left: 2px solid #eee;
    }
    .activity-item {
        position: relative;
        padding-bottom: 20px;
    }
    .activity-item::before {
        content: '';
        position: absolute;
        left: -27px;
        top: 5px;
        width: 12px;
        height: 12px;
        background: var(--primary);
        border-radius: 50%;
        border: 2px solid #fff;
    }
</style>
@endpush

@section('page_title', ___('Business Overview'))

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <!-- Stats Row -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="card info-card shadow-sm mb-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">{{ ___('Monthly Sales') }}</h6>
                                <h4 class="font-weight-bold mb-0">{{ number_format($totalSales, 2) }} {{ ___('EGP') }}</h4>
                            </div>
                            <div class="icon-box bg-soft-success text-success">
                                <i class="fas fa-shopping-cart"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="card info-card shadow-sm mb-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">{{ ___('Monthly Purchases') }}</h6>
                                <h4 class="font-weight-bold mb-0">{{ number_format($totalPurchases, 2) }} {{ ___('EGP') }}</h4>
                            </div>
                            <div class="icon-box bg-soft-danger text-danger">
                                <i class="fas fa-truck"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="card info-card shadow-sm mb-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">{{ ___('Active Leads') }}</h6>
                                <h4 class="font-weight-bold mb-0">{{ $activeLeads }}</h4>
                            </div>
                            <div class="icon-box bg-soft-info text-info">
                                <i class="fas fa-bullseye"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="card info-card shadow-sm mb-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">{{ ___('Team Size') }}</h6>
                                <h4 class="font-weight-bold mb-0">{{ $totalEmployees }}</h4>
                            </div>
                            <div class="icon-box bg-soft-primary text-primary">
                                <i class="fas fa-users-cog"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Main Chart: Sales vs Purchases -->
            <div class="col-lg-8">
                <div class="card card-modern shadow-sm mb-4">
                    <div class="card-header border-0 bg-transparent py-3">
                        <h5 class="card-title font-weight-bold">{{ ___('Sales vs Purchases Trend') }}</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="salesChart" height="300"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Side Activity -->
            <div class="col-lg-4">
                <div class="card card-modern shadow-sm mb-4">
                    <div class="card-header border-0 bg-transparent py-3">
                        <h5 class="card-title font-weight-bold">{{ ___('Recent Activity') }}</h5>
                    </div>
                    <div class="card-body">
                        <ul class="activity-feed">
                            @foreach($recentLogs as $log)
                            <li class="activity-item">
                                <div class="small font-weight-bold text-dark">{{ $log->user->name ?? 'System' }}</div>
                                <div class="small text-muted">{{ ___($log->action) }} {{ ___($log->model_type) }}</div>
                                <div class="x-small text-secondary">{{ $log->created_at->diffForHumans() }}</div>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Chart 2: Leads Growth -->
            <div class="col-lg-6">
                <div class="card card-modern shadow-sm mb-4">
                    <div class="card-header border-0 bg-transparent py-3">
                        <h5 class="card-title font-weight-bold">{{ ___('Active Campaigns') }}</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="leadsChart" height="250"></canvas>
                    </div>
                </div>
            </div>
            <!-- Chart 3: Distribution -->
            <div class="col-lg-6">
                <div class="card card-modern shadow-sm mb-4">
                    <div class="card-header border-0 bg-transparent py-3">
                        <h5 class="card-title font-weight-bold">{{ ___('Global Stats') }}</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="statsDoughnut" height="250"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
$(function() {
    // 1. Sales vs Purchases Line Chart
    const salesCtx = document.getElementById('salesChart').getContext('2d');
    new Chart(salesCtx, {
        type: 'line',
        data: {
            labels: @json($months),
            datasets: [
                {
                    label: "{{ ___('Sales') }}",
                    data: @json($salesData),
                    borderColor: '#28a745',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    fill: true,
                    tension: 0.4
                },
                {
                    label: "{{ ___('Purchases') }}",
                    data: @json($purchasesData),
                    borderColor: '#dc3545',
                    backgroundColor: 'rgba(220, 53, 69, 0.1)',
                    fill: true,
                    tension: 0.4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'top', labels: { usePointStyle: true } } }
        }
    });

    // 2. Leads Growth Bar Chart
    const leadsCtx = document.getElementById('leadsChart').getContext('2d');
    new Chart(leadsCtx, {
        type: 'bar',
        data: {
            labels: ['Total Leads'],
            datasets: [{
                label: 'Leads',
                data: [{{ $leadsCount }}],
                backgroundColor: '#17a2b8',
                borderRadius: 8
            }]
        },
        options: { maintainAspectRatio: false }
    });

    // 3. Distribution Doughnut
    const statCtx = document.getElementById('statsDoughnut').getContext('2d');
    new Chart(statCtx, {
        type: 'doughnut',
        data: {
            labels: ["{{ ___('Invoices') }}", "{{ ___('Leads') }}", "{{ ___('Employees') }}", "{{ ___('Production') }}"],
            datasets: [{
                data: [{{ $totalSales > 0 ? 30 : 0 }}, {{ $leadsCount }}, {{ $totalEmployees }}, {{ $productionCount }}],
                backgroundColor: ['#28a745', '#17a2b8', '#007bff', '#ffc107']
            }]
        },
        options: { maintainAspectRatio: false, cutout: '70%', plugins: { legend: { position: 'right' } } }
    });
});
</script>
@endpush
