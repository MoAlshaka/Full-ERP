@extends('tenant.layouts.master')

@section('title', ___('Warehouse Details'))

@section('page_title', ___('Warehouse Details'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.warehouses.index') }}">{{ ___('Warehouses') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Details') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="card card-modern">
            <div class="card-modern-header">
                <h3 class="card-title">{{ ___('Basic Warehouse Information') }}</h3>
                <a href="{{ route('tenant.warehouses.index') }}" class="btn btn-light" style="border-radius: 50rem;">
                    <i class="fas fa-arrow-right"></i> {{ ___('Back to Warehouses') }}
                </a>
            </div>
            <div class="card-body">
                <table class="table table-bordered">
                    <tr>
                        <th style="width: 200px; background: rgba(0,0,0,0.02);">{{ ___('Warehouse Name') }}</th>
                        <td>{{ $warehouse->name }}</td>
                    </tr>
                    <tr>
                        <th style="background: rgba(0,0,0,0.02);">{{ ___('Location') }}</th>
                        <td>{{ $warehouse->location ?? ___('None') }}</td>
                    </tr>
                    <tr>
                        <th style="background: rgba(0,0,0,0.02);">{{ ___('Status') }}</th>
                        <td>{!! $warehouse->status ? '<span class="badge badge-soft-success">'.___('Active').'</span>' : '<span class="badge badge-soft-danger">'.___('Inactive').'</span>' !!}</td>
                    </tr>
                    <tr>
                        <th style="background: rgba(0,0,0,0.02);">{{ ___('Created At') }}</th>
                        <td>{{ $warehouse->created_at->format('Y-m-d h:i A') }}</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
