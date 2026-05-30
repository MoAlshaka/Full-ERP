@extends('tenant.layouts.master')

@section('title', ___('Fixed Asset Details'))

@section('page_title', ___('Fixed Asset Details'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.fixed-assets.index') }}">{{ ___('Fixed Assets') }}</a></li>
    <li class="breadcrumb-item active">{{ $fixedAsset->name }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-8">
                <div class="card card-modern">
                    <div class="card-header">
                        <h3 class="card-title">{{ $fixedAsset->name }}</h3>
                        <div class="card-tools">
                            @if($fixedAsset->is_active)
                                <a href="{{ route('tenant.fixed-assets.edit', $fixedAsset) }}" class="btn btn-warning btn-sm">
                                    <i class="fas fa-edit"></i> {{ ___('Edit') }}
                                </a>
                                <a href="{{ route('tenant.fixed-assets.dispose', $fixedAsset) }}" class="btn btn-danger btn-sm">
                                    <i class="fas fa-trash"></i> {{ ___('Dispose') }}
                                </a>
                            @endif
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>{{ ___('Asset Code') }}:</strong> {{ $fixedAsset->asset_code }}</p>
                                <p><strong>{{ ___('Category') }}:</strong> {{ $fixedAsset->category->name ?? '-' }}</p>
                                <p><strong>{{ ___('Location') }}:</strong> {{ $fixedAsset->location->name ?? '-' }}</p>
                                <p><strong>{{ ___('Purchase Date') }}:</strong> {{ $fixedAsset->purchase_date }}</p>
                                <p><strong>{{ ___('Purchase Cost') }}:</strong> {{ number_format($fixedAsset->purchase_cost, 2) }}</p>
                                <p><strong>{{ ___('Salvage Value') }}:</strong> {{ number_format($fixedAsset->salvage_value, 2) }}</p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>{{ ___('Useful Life') }}:</strong> {{ $fixedAsset->useful_life_years }} {{ ___('Years') }}</p>
                                <p><strong>{{ ___('Depreciation Method') }}:</strong> {{ ___($fixedAsset->depreciation_method) }}</p>
                                <p><strong>{{ ___('Accumulated Depreciation') }}:</strong> {{ number_format($fixedAsset->accumulated_depreciation, 2) }}</p>
                                <p><strong>{{ ___('Net Book Value') }}:</strong> {{ number_format($fixedAsset->net_book_value, 2) }}</p>
                                <p><strong>{{ ___('Serial Number') }}:</strong> {{ $fixedAsset->serial_number ?? '-' }}</p>
                                <p><strong>{{ ___('Status') }}:</strong> 
                                    @if($fixedAsset->is_active)
                                        <span class="badge badge-success">{{ ___('Active') }}</span>
                                    @else
                                        <span class="badge badge-danger">{{ ___('Disposed') }}</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                        @if($fixedAsset->notes)
                            <div class="mt-3">
                                <p><strong>{{ ___('Notes') }}:</strong></p>
                                <p>{{ $fixedAsset->notes }}</p>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Depreciation History -->
                <div class="card card-modern mt-4">
                    <div class="card-header">
                        <h3 class="card-title">{{ ___('Depreciation History') }}</h3>
                        @if($fixedAsset->is_active)
                            <form action="{{ route('tenant.fixed-assets.calculate-depreciation', $fixedAsset) }}" method="POST" style="display: inline;">
                                @csrf
                                <button type="submit" class="btn btn-primary btn-sm">
                                    <i class="fas fa-calculator"></i> {{ ___('Calculate Depreciation') }}
                                </button>
                            </form>
                        @endif
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>{{ ___('Date') }}</th>
                                        <th>{{ ___('Amount') }}</th>
                                        <th>{{ ___('Notes') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($fixedAsset->depreciationEntries as $entry)
                                    <tr>
                                        <td>{{ $entry->depreciation_date }}</td>
                                        <td>{{ number_format($entry->amount, 2) }}</td>
                                        <td>{{ $entry->notes }}</td>
                                    </tr>
                                    @endforeach
                                    @if($fixedAsset->depreciationEntries->count() === 0)
                                    <tr>
                                        <td colspan="3" class="text-center">{{ ___('No depreciation entries found') }}</td>
                                    </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                @if(!$fixedAsset->is_active)
                    <div class="card card-modern bg-danger text-white">
                        <div class="card-body">
                            <h4>{{ ___('Asset Disposed') }}</h4>
                            <p>{{ ___('Disposal Date') }}: {{ $fixedAsset->disposal_date }}</p>
                            <p>{{ ___('Disposal Reason') }}: {{ $fixedAsset->disposal_reason }}</p>
                            <p>{{ ___('Disposal Value') }}: {{ number_format($fixedAsset->disposal_value, 2) }}</p>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
