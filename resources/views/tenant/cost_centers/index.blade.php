@extends('tenant.layouts.master')

@section('title', ___('Cost Centers'))

@section('page_title', ___('Cost Centers'))
@section('breadcrumb')
    <li class="breadcrumb-item active">{{ ___('Cost Centers') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <!-- Add Button -->
        <div class="d-flex mb-3">
            <a href="{{ route('tenant.cost-centers.create') }}" class="btn btn-success" style="border-radius: 50rem; padding: 0.75rem 1.5rem;">
                <i class="fas fa-plus"></i> {{ ___('Add Cost Center') }}
            </a>
        </div>

        <div class="card card-modern">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead style="background: rgba(0,0,0,0.02);">
                            <tr>
                                <th class="border-top-0">{{ ___('Code') }}</th>
                                <th class="border-top-0">{{ ___('Cost Center Name') }}</th>
                                <th class="border-top-0">{{ ___('Parent') }}</th>
                                <th class="border-top-0">{{ ___('Description') }}</th>
                                <th class="border-top-0">{{ ___('Status') }}</th>
                                <th class="border-top-0 text-right" style="width: 180px;">{{ ___('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($costCenters as $center)
                            <tr>
                                <td class="font-weight-bold">{{ $center->code ?: '-' }}</td>
                                <td class="font-weight-bold text-primary">{{ $center->name }}</td>
                                <td>
                                    @if($center->parent)
                                        <span class="badge badge-light">{{ $center->parent->name }}</span>
                                    @else
                                        <span class="text-muted">{{ ___('Main') }}</span>
                                    @endif
                                </td>
                                <td>{{ \Illuminate\Support\Str::limit($center->description, 30) }}</td>
                                <td>
                                    <div class="custom-control custom-switch custom-switch-md">
                                        <input type="checkbox" class="custom-control-input status-toggle" 
                                               id="statusSwitch{{ $center->id }}" 
                                               data-id="{{ $center->id }}"
                                               {{ $center->status ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="statusSwitch{{ $center->id }}" title="{{ $center->status ? ___('Active') : ___('Inactive') }}"></label>
                                    </div>
                                </td>
                                <td class="text-right">
                                    <div class="btn-group">
                                        @can('manage accounting')
                                        <a href="{{ route('tenant.cost-centers.edit', $center->id) }}" class="btn btn-circle btn-circle-info mx-1" title="{{ ___('Edit') }}">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="{{ route('tenant.cost-centers.destroy', $center->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('{{ ___('Are you sure?') }}');">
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
                                <td colspan="6" class="text-center py-4 text-muted">{{ ___('No cost centers found.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($costCenters->hasPages())
            <div class="card-footer bg-white border-top-0 d-flex justify-content-center">
                {{ $costCenters->links('pagination::bootstrap-4') }}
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
        let url = "{{ route('tenant.cost-centers.toggle-status', ':id') }}".replace(':id', id);
        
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
