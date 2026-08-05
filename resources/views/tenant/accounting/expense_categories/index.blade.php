@extends('tenant.layouts.master')

@section('title', ___('Expense Categories'))
@section('page_title', ___('Expense Categories'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('Accounting') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Expense Categories') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-4">
                <div class="card card-modern">
                    <div class="card-header border-0 bg-transparent py-3">
                        <h5 class="card-title font-weight-bold mb-0">{{ ___('Add Category') }}</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('tenant.expense-categories.store') }}" method="POST">
                            @csrf
                            <div class="form-group-modern mb-3">
                                <label>{{ ___('Category Name') }} <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control form-control-modern" required>
                            </div>
                            <div class="form-group-modern mb-3">
                                <label>{{ ___('Description') }}</label>
                                <textarea name="description" class="form-control form-control-modern" rows="3"></textarea>
                            </div>
                            <button type="submit" class="btn btn-modern-primary w-100">
                                <i class="fas fa-plus"></i> {{ ___('Add Category') }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card card-modern">
                    <div class="card-header border-0 bg-transparent py-3">
                        <h5 class="card-title font-weight-bold mb-0">{{ ___('All Categories') }}</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th>{{ ___('Name') }}</th>
                                        <th>{{ ___('Description') }}</th>
                                        <th class="text-center">{{ ___('Status') }}</th>
                                        <th class="text-center">{{ ___('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($categories as $category)
                                    <tr>
                                        <td class="font-weight-bold">{{ $category->name }}</td>
                                        <td>{{ $category->description ?? '-' }}</td>
                                        <td class="text-center">
                                            <form action="{{ route('tenant.expense-categories.toggle-status', $category) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-link p-0 m-0">
                                                    @if($category->status)
                                                        <span class="badge badge-success"><i class="fas fa-check-circle"></i> {{ ___('Active') }}</span>
                                                    @else
                                                        <span class="badge badge-danger"><i class="fas fa-times-circle"></i> {{ ___('Inactive') }}</span>
                                                    @endif
                                                </button>
                                            </form>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group">
                                                <form action="{{ route('tenant.expense-categories.destroy', $category) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ ___('Are you sure?') }}')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-light" title="{{ ___('Delete') }}">
                                                        <i class="fas fa-trash text-danger"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">{{ ___('No expense categories found.') }}</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @if($categories->hasPages())
                    <div class="card-footer bg-white border-top-0 d-flex justify-content-center">
                        {{ $categories->links('pagination::bootstrap-4') }}
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
