@extends('tenant.layouts.master')

@section('title', ___('Create Production Order'))

@section('page_title', ___('Launch Production'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('Manufacturing') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('tenant.mrp.production.index') }}">{{ ___('Production') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('New') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card card-modern shadow-lg border-0" style="border-radius: var(--radius-lg);">
                    <form action="{{ route('tenant.mrp.production.store') }}" method="POST">
                        @csrf
                        <div class="card-header bg-dark text-white border-0" style="border-top-left-radius: var(--radius-lg); border-top-right-radius: var(--radius-lg);">
                            <h3 class="card-title font-weight-bold">{{ ___('Order Details') }}</h3>
                        </div>
                        <div class="card-body p-4">
                            <div class="form-group form-group-modern">
                                <label>{{ ___('Finished Product (with BOM)') }} <span class="text-danger">*</span></label>
                                <select name="product_id" class="form-control form-control-modern select2" required>
                                    <option value="">-- {{ ___('Choose Product') }} --</option>
                                    @foreach($products as $p)
                                        <option value="{{ $p->id }}">{{ $p->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group form-group-modern">
                                        <label>{{ ___('Quantity to Manufacture') }} <span class="text-danger">*</span></label>
                                        <input type="number" step="0.001" name="quantity" class="form-control form-control-modern" value="1.000" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group form-group-modern">
                                        <label>{{ ___('Labor Cost (Per Unit)') }}</label>
                                        <input type="number" step="0.001" name="labor_cost_per_unit" class="form-control form-control-modern" value="0.000">
                                    </div>
                                </div>
                            </div>

                            <div class="form-group form-group-modern">
                                <label>{{ ___('Target Warehouse') }} <span class="text-danger">*</span></label>
                                <select name="warehouse_id" class="form-control form-control-modern select2" required>
                                    @foreach($warehouses as $w)
                                        <option value="{{ $w->id }}">{{ $w->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="card-footer bg-white border-0 p-4 pt-0">
                            <button type="submit" class="btn btn-dark btn-block py-3 font-weight-bold shadow-lg">
                                <i class="fas fa-industry mr-1"></i> {{ ___('Create Production Order') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
