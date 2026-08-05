@extends('tenant.layouts.master')

@section('title', ___('Bill of Materials'))

@section('page_title', ___('BOMS (Recipes)'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('Manufacturing') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('BOM') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="mb-4">
            <a href="{{ route('tenant.mrp.boms.create') }}" class="btn btn-modern-primary">
                <i class="fas fa-plus mr-1"></i> {{ ___('Create New BOM') }}
            </a>
        </div>

        <div class="card card-modern">
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>{{ ___('Finished Product') }}</th>
                            <th>{{ ___('Components Count') }}</th>
                            <th>{{ ___('Total Estimated Cost') }}</th>
                            <th class="text-right">{{ ___('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($boms as $bom)
                        <tr>
                            <td class="font-weight-bold">{{ $bom->product->name }}</td>
                            <td><span class="badge badge-light px-2">{{ $bom->items_count ?? $bom->items->count() }} {{ ___('items') }}</span></td>
                            <td>
                                <span class="text-primary font-weight-bold">{{ number_format($bom->estimated_cost, 3) }}</span>
                            </td>
                            <td class="text-right">
                                <div class="btn-group">
                                    <button class="btn btn-sm btn-soft-info" title="{{ ___('Edit') }}"><i class="fas fa-edit"></i></button>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">{{ ___('No BOMs defined yet.') }}</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="p-3 d-flex justify-content-center">
                    {{ $boms->links('pagination::bootstrap-4') }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
