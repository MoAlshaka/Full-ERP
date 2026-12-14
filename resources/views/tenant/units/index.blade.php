@extends('tenant.layouts.master')

@section('title', ___('Units'))

@section('page_title', ___('Units'))
@section('breadcrumb')
    <li class="breadcrumb-item active">{{ ___('Units') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        @can('manage units')
        <!-- Add Button -->
        <div class="d-flex mb-3">
            <a href="{{ route('tenant.units.create') }}" class="btn btn-success" style="border-radius: 50rem; padding: 0.75rem 1.5rem;">
                <i class="fas fa-plus"></i> {{ ___('Add Unit') }}
            </a>
        </div>
        @endcan

        <div class="card card-modern">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead style="background: rgba(0,0,0,0.02);">
                            <tr>
                                <th class="border-top-0">#</th>
                                <th class="border-top-0">{{ ___('Unit Name') }}</th>
                                <th class="border-top-0">{{ ___('Short Name') }}</th>
                                <th class="border-top-0">{{ ___('Base Unit') }}</th>
                                <th class="border-top-0">{{ ___('Conversion') }}</th>
                                <th class="border-top-0">{{ ___('Status') }}</th>
                                <th class="border-top-0 text-right" style="width: 180px;">{{ ___('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($units as $unit)
                            <tr>
                                <td>{{ $loop->iteration + ($units->currentPage() - 1) * $units->perPage() }}</td>
                                <td class="font-weight-bold">{{ $unit->name }}</td>
                                <td>{{ $unit->short_name }}</td>
                                <td>{{ $unit->baseUnit ? $unit->baseUnit->name : '-' }}</td>
                                <td>
                                    @if($unit->baseUnit)
                                        1 {{ $unit->name }} = {{ $unit->operator_value }} {{ $unit->baseUnit->name }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    <div class="custom-control custom-switch custom-switch-md">
                                        <input type="checkbox" class="custom-control-input status-toggle" 
                                               id="statusSwitch{{ $unit->id }}" 
                                               data-id="{{ $unit->id }}"
                                               {{ $unit->status ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="statusSwitch{{ $unit->id }}" title="{{ $unit->status ? ___('Active') : ___('Inactive') }}"></label>
                                    </div>
                                </td>
                                <td class="text-right">
                                    <div class="btn-group">
                                        @can('manage units')
                                        <a href="{{ route('tenant.units.edit', $unit->id) }}" class="btn btn-circle btn-circle-info mx-1" title="{{ ___('Edit') }}">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="{{ route('tenant.units.destroy', $unit->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('{{ ___('Are you sure?') }}');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-circle btn-circle-danger mx-1" title="{{ ___('Delete') }}">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">{{ ___('No units found.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($units->hasPages())
            <div class="card-footer bg-white border-top-0 d-flex justify-content-center">
                {{ $units->links('pagination::bootstrap-4') }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    $.ajaxSetup({
        headers: {'X-CSRF-TOKEN': '{{ csrf_token() }}'}
    });

    // Toggle Status
    $(document).on('change', '.status-toggle', function() {
        let id = $(this).data('id');
        let checkbox = $(this);
        let url = "{{ route('tenant.units.toggle-status', ':id') }}".replace(':id', id);
        
        $.ajax({
            url: url,
            type: 'POST',
            success: function(response) {
                checkbox.siblings('label').attr('title', checkbox.prop('checked') ? "{{ ___('Active') }}" : "{{ ___('Inactive') }}");
                toastr.success(response.message || "{{ ___('Status updated successfully.') }}");
            },
            error: function() {
                checkbox.prop('checked', !checkbox.prop('checked')); // Revert
                toastr.error("{{ ___('Error updating status.') }}");
            }
        });
    });
});
</script>
@endpush
