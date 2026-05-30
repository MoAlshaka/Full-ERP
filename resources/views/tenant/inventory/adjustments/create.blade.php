@extends('tenant.layouts.master')

@section('title', ___('New Stock Adjustment'))
@section('page_title', ___('New Stock Adjustment'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.products.index') }}">{{ ___('Inventory') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('tenant.adjustments.index') }}">{{ ___('Stock Adjustments') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('New Adjustment') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card card-modern">
                    <div class="card-header border-0 bg-transparent py-3">
                        <h5 class="card-title font-weight-bold mb-0">{{ ___('Adjustment Details') }}</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('tenant.adjustments.store') }}" method="POST">
                            @csrf
                            
                            <div class="row">
                                <div class="col-md-6 form-group-modern mb-3">
                                    <label>{{ ___('Warehouse') }} <span class="text-danger">*</span></label>
                                    <select name="warehouse_id" class="form-control form-control-modern select2" required>
                                        <option value="">-- {{ ___('Select Warehouse') }} --</option>
                                        @foreach($warehouses as $w)
                                            <option value="{{ $w->id }}" {{ old('warehouse_id') == $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('warehouse_id') <span class="text-danger small">{{ $message }}</span> @enderror
                                </div>

                                <div class="col-md-6 form-group-modern mb-3">
                                    <label>{{ ___('Product') }} <span class="text-danger">*</span></label>
                                    <select name="product_id" class="form-control form-control-modern select2" required>
                                        <option value="">-- {{ ___('Select Product') }} --</option>
                                        @foreach($products as $p)
                                            <option value="{{ $p->id }}" {{ old('product_id') == $p->id ? 'selected' : '' }} data-unit-id="{{ $p->unit_id }}">{{ $p->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('product_id') <span class="text-danger small">{{ $message }}</span> @enderror
                                </div>

                                <div class="col-md-6 form-group-modern mb-3">
                                    <label>{{ ___('Unit') }} <span class="text-danger">*</span></label>
                                    <select name="unit_id" id="unit_id" class="form-control form-control-modern select2" required>
                                        <option value="">-- {{ ___('Select Unit') }} --</option>
                                    </select>
                                    @error('unit_id') <span class="text-danger small">{{ $message }}</span> @enderror
                                </div>

                                <div class="col-md-6 form-group-modern mb-3">
                                    <label>{{ ___('Adjustment Type') }} <span class="text-danger">*</span></label>
                                    <select name="adjustment_type" class="form-control form-control-modern select2" required>
                                        <option value="add" {{ old('adjustment_type') == 'add' ? 'selected' : '' }}>{{ ___('Add to Stock (+)') }}</option>
                                        <option value="subtract" {{ old('adjustment_type') == 'subtract' ? 'selected' : '' }}>{{ ___('Subtract from Stock (-)') }}</option>
                                    </select>
                                    @error('adjustment_type') <span class="text-danger small">{{ $message }}</span> @enderror
                                </div>

                                <div class="col-md-6 form-group-modern mb-3">
                                    <label>{{ ___('Quantity') }} <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" min="0.01" name="quantity" class="form-control form-control-modern" value="{{ old('quantity') }}" required>
                                    @error('quantity') <span class="text-danger small">{{ $message }}</span> @enderror
                                </div>

                                <div class="col-md-12 form-group-modern mb-4">
                                    <label>{{ ___('Reason / Notes') }}</label>
                                    <textarea name="notes" class="form-control form-control-modern" rows="3" placeholder="{{ ___('e.g. Broken item, missing from inventory, etc.') }}">{{ old('notes') }}</textarea>
                                    @error('notes') <span class="text-danger small">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <div class="d-flex justify-content-end gap-2 mt-2">
                                <a href="{{ route('tenant.adjustments.index') }}" class="btn btn-light" style="border-radius: 50rem;">
                                    {{ ___('Cancel') }}
                                </a>
                                <button type="submit" class="btn btn-modern-primary ml-2">
                                    <i class="fas fa-save"></i> {{ ___('Save Adjustment') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    const allUnits = @json($units);

    $(document).on('change', 'select[name="product_id"]', function() {
        let baseUnitId = $(this).find(':selected').data('unit-id');
        let unitSelect = $('#unit_id');
        unitSelect.empty();
        
        if (baseUnitId) {
            let relatedUnits = allUnits.filter(u => u.id == baseUnitId || u.base_unit_id == baseUnitId);
            relatedUnits.forEach(u => {
                unitSelect.append(`<option value="${u.id}" ${u.id == baseUnitId ? 'selected' : ''}>${u.short_name}</option>`);
            });
        } else {
            unitSelect.append('<option value="">--</option>');
        }
        unitSelect.trigger('change');
    });

    // Trigger change if editing or validation failed
    if($('select[name="product_id"]').val()) {
        $('select[name="product_id"]').trigger('change');
    }
});
</script>
@endpush
