@extends('tenant.layouts.master')

@section('title', ___('Sales Delegates'))

@section('page_title', ___('Sales Delegates'))
@section('breadcrumb')
    <li class="breadcrumb-item active">{{ ___('Sales Delegates') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <!-- Add Button -->
        <div class="d-flex mb-3">
            @can('create delegates')
                <a href="{{ route('tenant.delegates.create') }}" class="btn btn-success" style="border-radius: 50rem; padding: 0.75rem 1.5rem;">
                    <i class="fas fa-plus"></i> {{ ___('Add Delegate') }}
                </a>
            @endcan
        </div>

        <div class="card card-modern">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead style="background: rgba(0,0,0,0.02);">
                            <tr>
                                <th class="border-top-0">#</th>
                                <th class="border-top-0">{{ ___('Delegate Name') }}</th>
                                <th class="border-top-0">{{ ___('Phone') }}</th>
                                <th class="border-top-0">{{ ___('Commission Type') }}</th>
                                <th class="border-top-0">{{ ___('Commission Value') }}</th>
                                <th class="border-top-0">{{ ___('Status') }}</th>
                                <th class="border-top-0 text-right" style="width: 180px;">{{ ___('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($delegates as $delegate)
                            <tr>
                                <td>{{ $loop->iteration + ($delegates->currentPage() - 1) * $delegates->perPage() }}</td>
                                <td class="font-weight-bold text-primary">{{ $delegate->name }}</td>
                                <td>{{ $delegate->phone ?: '-' }}</td>
                                <td>
                                    @if($delegate->commission_type == 'percentage')
                                        <span class="badge badge-info">{{ ___('Percentage (%)') }}</span>
                                    @else
                                        <span class="badge badge-secondary">{{ ___('Fixed Amount') }}</span>
                                    @endif
                                </td>
                                <td class="font-weight-bold">
                                    {{ number_format($delegate->commission_value, 2) }}
                                    @if($delegate->commission_type == 'percentage') % @endif
                                </td>
                                <td>
                                    <div class="custom-control custom-switch custom-switch-md">
                                        <input type="checkbox" class="custom-control-input status-toggle" 
                                               id="statusSwitch{{ $delegate->id }}" 
                                               data-id="{{ $delegate->id }}"
                                               {{ $delegate->status ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="statusSwitch{{ $delegate->id }}" title="{{ $delegate->status ? ___('Active') : ___('Inactive') }}"></label>
                                    </div>
                                </td>
                                <td class="text-right">
                                    <form action="{{ route('tenant.delegates.destroy', $delegate->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('{{ ___('Are you sure?') }}');">
                                        @csrf
                                        @method('DELETE')
                                        <div class="btn-group">
                                            @can('edit delegates')
                                                <a href="{{ route('tenant.delegates.edit', $delegate->id) }}" class="btn btn-circle btn-circle-info mx-1" title="{{ ___('Edit') }}">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            @endcan
                                            @can('delete delegates')
                                                <button type="submit" class="btn btn-circle btn-circle-danger mx-1" title="{{ ___('Delete') }}">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            @endcan
                                        </div>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">{{ ___('No delegates found.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($delegates->hasPages())
            <div class="card-footer bg-white border-top-0 d-flex justify-content-center">
                {{ $delegates->links('pagination::bootstrap-4') }}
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
        let url = "{{ route('tenant.delegates.toggle-status', ':id') }}".replace(':id', id);
        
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
