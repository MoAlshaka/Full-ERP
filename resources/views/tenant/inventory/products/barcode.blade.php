@extends('tenant.layouts.master')

@section('title', ___('Print Barcodes'))
@section('page_title', ___('Print Barcodes'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.products.index') }}">{{ ___('Products') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Print Barcodes') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card card-modern">
                    <div class="card-header border-0 bg-transparent py-3">
                        <h5 class="card-title font-weight-bold mb-0">
                            <i class="fas fa-barcode text-primary mr-2"></i> {{ ___('Generate Barcodes') }}
                        </h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('tenant.products.generate-barcode') }}" method="POST" target="_blank">
                            @csrf
                            <div class="form-group-modern mb-4">
                                <label>{{ ___('Select Product') }} <span class="text-danger">*</span></label>
                                <select name="product_id" class="form-control form-control-modern select2" required>
                                    <option value="">-- {{ ___('Choose a product') }} --</option>
                                    @foreach($products as $product)
                                        <option value="{{ $product->id }}">
                                            {{ $product->name }} 
                                            ({{ $product->sku ? $product->sku : str_pad($product->id, 8, '0', STR_PAD_LEFT) }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            
                            <div class="form-group-modern mb-4">
                                <label>{{ ___('Quantity to Print') }} <span class="text-danger">*</span></label>
                                <input type="number" name="quantity" class="form-control form-control-modern" min="1" max="100" value="10" required>
                                <small class="text-muted">{{ ___('Maximum 100 per request') }}</small>
                            </div>

                            <button type="submit" class="btn btn-modern-primary w-100">
                                <i class="fas fa-print"></i> {{ ___('Generate & Print') }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
