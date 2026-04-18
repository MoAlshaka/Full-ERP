@extends('admin.layouts.master')

@section('title', ___('System Admin Dashboard'))
@section('page_title', ___('System Admin Dashboard'))

@section('breadcrumb')
    <li class="breadcrumb-item active">{{ ___('Dashboard') }}</li>
@endsection

@section('content')
<div class="container-fluid animate-fade-in">
    <!-- Welcome Section -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card card-modern border-0 shadow-sm" style="background: var(--primary-gradient); color: white;">
                <div class="card-body p-4 d-flex align-items-center justify-content-between">
                    <div>
                        <h2 class="font-weight-bold mb-1" style="font-family: 'Outfit', sans-serif;">{{ ___('Welcome back, Admin!') }}</h2>
                        <p class="mb-0 opacity-8">{{ ___('Here is what is happening with your platform today.') }}</p>
                    </div>
                    <div class="d-none d-md-block">
                        <i class="fas fa-chart-line fa-4x opacity-2"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="row">
        @php
            $stats = [
                ['label' => 'Total Tenants', 'value' => \App\Models\Tenant::count(), 'icon' => 'fas fa-building', 'color' => 'primary', 'trend' => '+12%'],
                ['label' => 'Total Users', 'value' => \App\Models\User::count(), 'icon' => 'fas fa-users', 'color' => 'success', 'trend' => '+5%'],
                ['label' => 'Active Plans', 'value' => \App\Models\Tenant::where('status', 'active')->count(), 'icon' => 'fas fa-gem', 'color' => 'purple', 'trend' => 'Stable'],
                ['label' => 'Platform Revenue', 'value' => '$12,450', 'icon' => 'fas fa-wallet', 'color' => 'info', 'trend' => '+18%'],
            ];
        @endphp

        @foreach($stats as $stat)
        <div class="col-lg-3 col-6 mb-4">
            <div class="card card-modern h-100 border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="avatar-md bg-soft-{{ $stat['color'] }} text-{{ $stat['color'] }} rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 48px; height: 48px;">
                            <i class="{{ $stat['icon'] }} fa-lg"></i>
                        </div>
                        <span class="badge badge-soft-{{ $stat['color'] === 'purple' ? 'purple' : $stat['color'] }} px-2 py-1 rounded-pill small font-weight-bold">
                            {{ $stat['trend'] }}
                        </span>
                    </div>
                    <h3 class="font-weight-bold mb-1 text-dark">{{ $stat['value'] }}</h3>
                    <p class="text-muted small mb-0 text-uppercase font-weight-600 letter-spacing-1">{{ ___($stat['label']) }}</p>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <!-- Recent Activity & Quick Actions -->
    <div class="row">
        <div class="col-lg-8 mb-4">
            <div class="card card-modern border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom-0 pt-4 px-4">
                    <h5 class="font-weight-bold mb-0 text-dark"><i class="fas fa-history mr-2 text-primary"></i> {{ ___('Recent Tenants') }}</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light-soft text-muted small text-uppercase">
                                <tr>
                                    <th class="px-4 py-3 border-0">{{ ___('Tenant') }}</th>
                                    <th class="px-4 py-3 border-0">{{ ___('Plan') }}</th>
                                    <th class="px-4 py-3 border-0 text-right">{{ ___('Date') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach(\App\Models\Tenant::latest()->take(5)->get() as $tenant)
                                <tr>
                                    <td class="px-4 py-3 border-0">
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-xs mr-2 bg-primary-soft text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; font-size: 10px; font-weight: 700;">
                                                {{ strtoupper(substr($tenant->name, 0, 1)) }}
                                            </div>
                                            <span class="font-weight-600 text-dark">{{ $tenant->name }}</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 border-0">
                                        <span class="badge badge-soft-primary px-2 py-1 rounded-pill small">{{ ucfirst($tenant->plan) }}</span>
                                    </td>
                                    <td class="px-4 py-3 border-0 text-right text-muted small">
                                        {{ $tenant->created_at->diffForHumans() }}
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4 mb-4">
            <div class="card card-modern border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom-0 pt-4 px-4">
                    <h5 class="font-weight-bold mb-0 text-dark"><i class="fas fa-rocket mr-2 text-success"></i> {{ ___('Quick Actions') }}</h5>
                </div>
                <div class="card-body p-4">
                    <a href="{{ route('admin.tenants.index') }}" class="btn btn-outline-primary btn-block rounded-pill py-3 mb-3 d-flex align-items-center justify-content-center transition-all hover-lift">
                        <i class="fas fa-plus-circle mr-2"></i> {{ ___('Create New Tenant') }}
                    </a>
                    <button class="btn btn-outline-info btn-block rounded-pill py-3 mb-3 d-flex align-items-center justify-content-center transition-all hover-lift">
                        <i class="fas fa-cog mr-2"></i> {{ ___('Platform Settings') }}
                    </button>
                    <button class="btn btn-outline-purple btn-block rounded-pill py-3 d-flex align-items-center justify-content-center transition-all hover-lift">
                        <i class="fas fa-file-alt mr-2"></i> {{ ___('View Sales Reports') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .opacity-8 { opacity: 0.8; }
    .opacity-2 { opacity: 0.2; }
    .letter-spacing-1 { letter-spacing: 0.5px; }
    .bg-light-soft { background-color: #fcfdfe; }
    .bg-soft-primary { background-color: rgba(99, 102, 241, 0.1); }
    .bg-soft-success { background-color: rgba(34, 197, 94, 0.1); }
    .bg-soft-purple { background-color: rgba(168, 85, 247, 0.1); }
    .bg-soft-info { background-color: rgba(59, 130, 246, 0.1); }
    .text-purple { color: #a855f7; }
    .btn-outline-purple { color: #a855f7; border-color: #a855f7; }
    .btn-outline-purple:hover { background-color: #a855f7; color: white; }
    .hover-lift:hover { transform: translateY(-3px); box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
</style>
@endpush
