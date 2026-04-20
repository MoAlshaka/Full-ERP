@extends('tenant.layouts.master')

@section('title', ___('Create BOM'))

@section('page_title', ___('Define New Recipe'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('Manufacturing') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('tenant.mrp.boms.index') }}">{{ ___('BOM') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Create') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <form action="{{ route('tenant.mrp.boms.store') }}" method="POST">
            @csrf
            <div class="row">
                <div class="col-md-4">
                    <div class="card card-modern">
                        <div class="card-header border-0 bg-transparent">
                            <h3 class="card-title font-weight-bold">{{ ___('Finished Good') }}</h3>
                        </div>
                        <div class="card-body">
                            <div class="form-group form-group-modern">
                                <label>{{ ___('Target Product') }} <span class="text-danger">*</span></label>
                                <select name="product_id" class="form-control form-control-modern select2" required>
                                    <option value="">-- {{ ___('Choose Product') }} --</option>
                                    @foreach($products as $p)
                                        <option value="{{ $p->id }}">{{ $p->name }}</option>
                                    @endforeach
                                </select>
                                <small class="text-muted">{{ ___('The product you are going to manufacture.') }}</small>
                            </div>
                            <div class="form-group form-group-modern">
                                <label>{{ ___('Notes') }}</label>
                                <textarea name="notes" rows="3" class="form-control form-control-modern"></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-8">
                    <div class="card card-modern">
                        <div class="card-header border-0 bg-transparent">
                            <h3 class="card-title font-weight-bold">{{ ___('Components / Raw Materials') }}</h3>
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-clean mb-0" id="bom-items-table">
                                <thead>
                                    <tr>
                                        <th width="40%">{{ ___('Product') }}</th>
                                        <th>{{ ___('Quantity') }}</th>
                                        <th>{{ ___('Waste %') }}</th>
                                        <th class="text-center"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Dynamic rows will be here -->
                                </tbody>
                            </table>
                        </div>
                        <div class="card-footer bg-transparent border-0">
                            <button type="button" class="btn btn-sm btn-soft-primary" id="add-item-btn">
                                <i class="fas fa-plus mr-1"></i> {{ ___('Add Material') }}
                            </button>
                        </div>
                    </div>
                    
                    <div class="mt-4 text-right">
                        <button type="submit" class="btn btn-primary px-5 py-2 font-weight-bold shadow-sm">{{ ___('Save Recipe') }}</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<template id="item-row-template">
    <tr>
        <td>
            <select name="items[INDEX][product_id]" class="form-control form-control-modern select2-dynamic" required>
                <option value="">-- {{ ___('Choose material') }} --</option>
                @foreach($products as $p)
                    <option value="{{ $p->id }}">{{ $p->name }}</option>
                @endforeach
            </select>
        </td>
        <td><input type="number" step="0.0001" name="items[INDEX][quantity]" class="form-control form-control-modern" required></td>
        <td><input type="number" step="0.01" name="items[INDEX][waste_percentage]" class="form-control form-control-modern" value="0.00"></td>
        <td class="text-center">
            <button type="button" class="btn btn-sm btn-soft-danger remove-item-btn"><i class="fas fa-times"></i></button>
        </td>
    </tr>
</template>
@endsection

@push('scripts')
<script>
$(function() {
    let rowIndex = 0;

    function addItem() {
        let template = $('#item-row-template').html();
        let html = template.replace(/INDEX/g, rowIndex);
        $('#bom-items-table tbody').append(html);
        
        // Init select2 for the new row
        $('.select2-dynamic').select2({ theme: 'bootstrap4', width: '100%' });
        
        rowIndex++;
    }

    $('#add-item-btn').on('click', addItem);
    
    $(document).on('click', '.remove-item-btn', function() {
        $(this).closest('tr').remove();
    });

    // Add first item by default
    addItem();
});
</script>
@endpush
