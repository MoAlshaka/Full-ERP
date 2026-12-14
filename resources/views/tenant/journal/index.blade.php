@extends('tenant.layouts.master')

@section('title', ___('Journal Entries'))
@section('page_title', ___('Journal Entries'))
@section('breadcrumb')
    <li class="breadcrumb-item active">{{ ___('Journal Entries') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        @can('manage accounting')
        <!-- Header Actions -->
        <div class="d-flex justify-content-between mb-3">
            <a href="{{ route('tenant.journal.create') }}" class="btn btn-success" style="border-radius: 50rem; padding: 0.75rem 1.5rem;">
                <i class="fas fa-plus"></i> {{ ___('New Journal Entry') }}
            </a>
        </div>
        @endcan

        <!-- Filters -->
        <div class="card card-modern mb-4">
            <div class="card-body">
                <form action="" method="GET">
                    <div class="row align-items-end">
                        <div class="col-md-2 form-group-modern">
                            <label>{{ ___('From Date') }}</label>
                            <input type="date" name="from" class="form-control form-control-modern" value="{{ request('from') }}">
                        </div>
                        <div class="col-md-2 form-group-modern">
                            <label>{{ ___('To Date') }}</label>
                            <input type="date" name="to" class="form-control form-control-modern" value="{{ request('to') }}">
                        </div>
                        <div class="col-md-2 form-group-modern">
                            <label>{{ ___('Type') }}</label>
                            <select name="type" class="form-control form-control-modern">
                                <option value="">{{ ___('All') }}</option>
                                <option value="auto" {{ request('type') === 'auto' ? 'selected' : '' }}>{{ ___('Auto') }}</option>
                                <option value="manual" {{ request('type') === 'manual' ? 'selected' : '' }}>{{ ___('Manual') }}</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group-modern">
                            <label>{{ ___('Search (Ref / Description)') }}</label>
                            <input type="text" name="search" class="form-control form-control-modern" value="{{ request('search') }}" placeholder="{{ ___('Search...') }}">
                        </div>
                        <div class="col-md-2 mb-1 d-flex">
                            <button type="submit" class="btn btn-modern-primary ml-2">
                                <i class="fas fa-search"></i> {{ ___('Search') }}
                            </button>
                            <a href="{{ route('tenant.journal.index') }}" class="btn btn-light ml-2" style="border-radius: 50%; width: 44px; height: 44px; display: flex; align-items: center; justify-content: center; border: 1px solid var(--glass-border);" title="{{ ___('Clear') }}">
                                <i class="fas fa-sync-alt text-muted"></i>
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card card-modern">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead style="background: rgba(0,0,0,0.02);">
                            <tr>
                                <th class="border-top-0">#</th>
                                <th class="border-top-0">{{ ___('Date') }}</th>
                                <th class="border-top-0">{{ ___('Type') }}</th>
                                <th class="border-top-0">{{ ___('Reference') }}</th>
                                <th class="border-top-0">{{ ___('Description') }}</th>
                                <th class="border-top-0 text-right">{{ ___('Total Debit') }}</th>
                                <th class="border-top-0">{{ ___('Created By') }}</th>
                                <th class="border-top-0 text-right" style="width: 130px;">{{ ___('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($entries as $entry)
                            <tr>
                                <td class="font-weight-bold text-muted">{{ $entry->id }}</td>
                                <td>{{ \Carbon\Carbon::parse($entry->date)->format('Y-m-d') }}</td>
                                <td>
                                    @if($entry->type === 'manual')
                                        <span class="badge badge-info px-2">{{ ___('Manual') }}</span>
                                    @else
                                        <span class="badge badge-secondary px-2">{{ ___('Auto') }}</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('tenant.journal.show', $entry->id) }}" class="badge badge-soft-primary px-2">
                                        {{ $entry->reference_no ?: ('JE-' . $entry->id) }}
                                    </a>
                                </td>
                                <td>{{ \Illuminate\Support\Str::limit($entry->description, 50) }}</td>
                                <td class="text-right font-weight-bold text-success">
                                    {{ number_format($entry->items->sum('debit'), 2) }}
                                </td>
                                <td class="text-muted small">{{ $entry->user?->name ?? ___('System') }}</td>
                                <td class="text-right">
                                        <div class="btn-group">
                                            <a href="{{ route('tenant.journal.show', $entry->id) }}" class="btn btn-circle btn-circle-info mx-1" title="{{ ___('View') }}">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            @if($entry->type === 'manual')
                                            @can('manage accounting')
                                            <form action="{{ route('tenant.journal.destroy', $entry->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('{{ ___('Are you sure? This cannot be undone!') }}');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-circle btn-circle-danger mx-1" title="{{ ___('Delete') }}">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                            @endcan
                                            @endif
                                        </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">{{ ___('No journal entries found.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($entries->hasPages())
            <div class="card-footer bg-white border-top-0 d-flex justify-content-center">
                {{ $entries->links('pagination::bootstrap-4') }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
