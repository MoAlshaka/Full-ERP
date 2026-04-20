@extends('tenant.layouts.master')

@section('title', ___('Daily Attendance'))

@section('page_title', ___('Attendance Tracking'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('HR') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Attendance') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <!-- Date Selector -->
        <div class="card card-modern mb-4">
            <div class="card-body">
                <form action="{{ route('tenant.hr.attendance.index') }}" method="GET">
                    <div class="row align-items-end">
                        <div class="col-md-4 form-group form-group-modern mb-0">
                            <label>{{ ___('Date') }}</label>
                            <input type="date" name="date" class="form-control form-control-modern" value="{{ $date }}" onchange="this.form.submit()">
                        </div>
                        <div class="col-md-4">
                            <span class="badge badge-soft-info p-2">
                                <i class="fas fa-calendar-alt mr-1"></i> {{ date('l', strtotime($date)) }}
                                @if(date('l', strtotime($date)) == 'Friday')
                                    ({{ ___('Official Holiday') }})
                                @endif
                            </span>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card card-modern">
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>{{ ___('Employee') }}</th>
                            <th>{{ ___('Status') }}</th>
                            <th>{{ ___('Check-in') }}</th>
                            <th>{{ ___('Check-out') }}</th>
                            <th class="text-right">{{ ___('Update') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($employees as $emp)
                            @php $att = $attendances->get($emp->id); @endphp
                            <tr id="row-{{ $emp->id }}">
                                <td><span class="font-weight-bold">{{ $emp->name }}</span></td>
                                <td>
                                    <select class="form-control form-control-sm status-select" data-id="{{ $emp->id }}">
                                        @php $currentStatus = $att ? $att->status : (date('l', strtotime($date)) == 'Friday' ? 'holiday' : 'present'); @endphp
                                        <option value="present" {{ $currentStatus == 'present' ? 'selected' : '' }}>{{ ___('Present') }}</option>
                                        <option value="late" {{ $currentStatus == 'late' ? 'selected' : '' }}>{{ ___('Late') }}</option>
                                        <option value="absent" {{ $currentStatus == 'absent' ? 'selected' : '' }}>{{ ___('Absent') }}</option>
                                        <option value="holiday" {{ $currentStatus == 'holiday' ? 'selected' : '' }}>{{ ___('Holiday') }}</option>
                                    </select>
                                </td>
                                <td><input type="time" class="form-control form-control-sm check-in" value="{{ $att ? $att->check_in : '' }}"></td>
                                <td><input type="time" class="form-control form-control-sm check-out" value="{{ $att ? $att->check_out : '' }}"></td>
                                <td class="text-right">
                                    <button class="btn btn-sm btn-primary save-btn" data-id="{{ $emp->id }}">
                                        <i class="fas fa-save"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    $('.save-btn').on('click', function() {
        let id = $(this).data('id');
        let row = $('#row-' + id);
        let data = {
            _token: '{{ csrf_token() }}',
            employee_id: id,
            date: '{{ $date }}',
            status: row.find('.status-select').val(),
            check_in: row.find('.check-in').val(),
            check_out: row.find('.check-out').val(),
        };

        $(this).html('<i class="fas fa-spinner fa-spin"></i>');

        $.ajax({
            url: "{{ route('tenant.hr.attendance.store') }}",
            type: 'POST',
            data: data,
            success: (res) => {
                toastr.success("{{ ___('Attendance saved.') }}");
                $(this).html('<i class="fas fa-check"></i>').removeClass('btn-primary').addClass('btn-success');
                setTimeout(() => $(this).html('<i class="fas fa-save"></i>').removeClass('btn-success').addClass('btn-primary'), 1000);
            }
        });
    });
});
</script>
@endpush
