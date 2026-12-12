@extends('tenant.layouts.master')

@section('title', ___('Product Details'))

@section('page_title', ___('Product Details'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.products.index') }}">{{ ___('Products') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Details') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="card card-modern">
            <div class="card-modern-header d-flex justify-content-between">
                <h3 class="card-title">{{ ___('Basic Product Information') }}</h3>
                <div>
                    <span class="badge badge-soft-primary px-3 py-2 text-md ml-2 border">SKU: {{ $product->sku }}</span>
                    <a href="{{ route('tenant.products.index') }}" class="btn btn-light" style="border-radius: 50rem;">
                        <i class="fas fa-arrow-right"></i> {{ ___('Back to Products') }}
                    </a>
                </div>
            </div>
            <div class="card-body">
                <table class="table table-bordered">
                    <tr>
                        <th style="width: 200px; background: rgba(0,0,0,0.02);">{{ ___('Product Name') }}</th>
                        <td>{{ $product->name }}</td>
                    </tr>
                    <tr>
                        <th style="background: rgba(0,0,0,0.02);">{{ ___('Parent Category') }}</th>
                        <td>
                            @if($product->category)
                                <span class="badge badge-soft-info">{{ $product->category->name }}</span>
                            @else
                                <span class="text-muted">{{ ___('None') }}</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th style="background: rgba(0,0,0,0.02);">{{ ___('Brand Name') }}</th>
                        <td>
                            @if($product->brand)
                                <span class="font-weight-bold text-dark">{{ $product->brand->name }}</span>
                            @else
                                <span class="text-muted">{{ ___('None') }}</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th style="background: rgba(0,0,0,0.02);">{{ ___('Barcode') }}</th>
                        <td>{{ $product->barcode ?? ___('None') }}</td>
                    </tr>
                    <tr>
                        <th style="background: rgba(0,0,0,0.02);">{{ ___('Cost Price') }}</th>
                        <td class="text-muted font-weight-bold">{{ number_format($product->cost_price, 2) }}</td>
                    </tr>
                    <tr>
                        <th style="background: rgba(0,0,0,0.02);">{{ ___('Selling Price') }}</th>
                        <td class="text-success font-weight-bold">{{ number_format($product->selling_price, 2) }}</td>
                    </tr>
                    <tr>
                        <th style="background: rgba(0,0,0,0.02);">{{ ___('Description') }}</th>
                        <td>{{ $product->description ?? ___('None') }}</td>
                    </tr>
                    <tr>
                        <th style="background: rgba(0,0,0,0.02);">{{ ___('Status') }}</th>
                        <td>{!! $product->status ? '<span class="badge badge-soft-success">'.___('Active').'</span>' : '<span class="badge badge-soft-danger">'.___('Inactive').'</span>' !!}</td>
                    </tr>
                    <tr>
                        <th style="background: rgba(0,0,0,0.02);">{{ ___('Created At') }}</th>
                        <td>{{ $product->created_at->format('Y-m-d h:i A') }}</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
