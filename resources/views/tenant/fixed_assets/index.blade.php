@extends('tenant.layouts.master')

@section('title', ___('Fixed Assets'))

@section('page_title', ___('Fixed Assets Management'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('Fixed Assets') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('All Assets') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="card card-modern">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="card-title">{{ ___('Fixed Assets') }}</h3>
                    @can('create fixed assets')
                        <a href="{{ route('tenant.fixed-assets.create') }}" class="btn btn-primary">
                            <i class="fas fa-plus mr-1"></i> {{ ___('Add Asset') }}
                        </a>
                    @endcan
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>{{ ___('Asset Code') }}</th>
                                <th>{{ ___('Name') }}</th>
                                <th>{{ ___('Category') }}</th>
                                <th>{{ ___('Purchase Date') }}</th>
                                <th>{{ ___('Purchase Cost') }}</th>
                                <th>{{ ___('Current Value') }}</th>
                                <th>{{ ___('Status') }}</th>
                                <th>{{ ___('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($assets as $asset)
                            <tr>
                                <td>{{ $asset->asset_code }}</td>
                                <td>{{ $asset->name }}</td>
                                <td>{{ $asset->category->name ?? '-' }}</td>
                                <td>{{ $asset->purchase_date }}</td>
                                <td>{{ number_format($asset->purchase_cost, 2) }}</td>
                                <td>{{ number_format($asset->calculateNetBookValue(), 2) }}</td>
                                <td>
                                    @if($asset->is_active)
                                        <span class="badge badge-success">{{ ___('Active') }}</span>
                                    @else
                                        <span class="badge badge-danger">{{ ___('Disposed') }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="btn-group">
                                        @can('view fixed assets')
                                            <a href="{{ route('tenant.fixed-assets.show', $asset) }}" class="btn btn-sm btn-info">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        @endcan
                                        @if($asset->is_active)
                                            @can('edit fixed assets')
                                                <a href="{{ route('tenant.fixed-assets.edit', $asset) }}" class="btn btn-sm btn-warning">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            @endcan
                                            @can('delete fixed assets')
                                                <form action="{{ route('tenant.fixed-assets.destroy', $asset) }}" method="POST" style="display: inline;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('{{ ___('Are you sure?') }}')">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            @endcan
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-3 d-flex justify-content-center">
                    {{ $assets->links('pagination::bootstrap-4') }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
