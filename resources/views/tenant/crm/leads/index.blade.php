@extends('tenant.layouts.master')

@section('title', ___('Leads Management'))

@section('page_title', ___('Leads & Prospects'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('CRM') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Leads') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <!-- Action Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <button class="btn btn-modern-primary" data-toggle="modal" data-target="#createLeadModal">
                <i class="fas fa-plus mr-1"></i> {{ ___('Add New Lead') }}
            </button>
        </div>

        <div class="card card-modern">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>{{ ___('Name') }}</th>
                                <th>{{ ___('Contact') }}</th>
                                <th>{{ ___('Source') }}</th>
                                <th>{{ ___('Status') }}</th>
                                <th>{{ ___('Follow-up') }}</th>
                                <th class="text-right">{{ ___('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($leads as $lead)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-sm bg-soft-primary text-primary mr-3 text-center" style="width: 35px; height: 35px; line-height: 35px; border-radius: 50%;">
                                            {{ strtoupper(substr($lead->name, 0, 1)) }}
                                        </div>
                                        <span class="font-weight-bold">{{ $lead->name }}</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="small text-muted"><i class="fas fa-envelope mr-1"></i> {{ $lead->email ?? '---' }}</div>
                                    <div class="small text-muted"><i class="fas fa-phone mr-1"></i> {{ $lead->phone ?? '---' }}</div>
                                </td>
                                <td><span class="badge badge-light px-2">{{ $lead->source ?? '---' }}</span></td>
                                <td>
                                    @php 
                                        $colors = [
                                            'new' => 'primary', 
                                            'contacted' => 'info', 
                                            'interested' => 'success', 
                                            'unqualified' => 'secondary',
                                            'converted' => 'success'
                                        ];
                                    @endphp
                                    <span class="badge badge-soft-{{ $status_color = $colors[$lead->status] ?? 'secondary' }} px-2">
                                        {{ strtoupper(___($lead->status)) }}
                                    </span>
                                </td>
                                <td>
                                    @if($lead->next_follow_up_date)
                                        <span class="text-{{ \Carbon\Carbon::parse($lead->next_follow_up_date)->isPast() && $lead->status !== 'converted' ? 'danger' : 'primary' }} small">
                                            <i class="far fa-calendar-alt mr-1"></i> {{ $lead->next_follow_up_date }}
                                        </span>
                                    @else
                                        <span class="text-muted small">---</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    <div class="btn-group">
                                        <button class="btn btn-sm btn-soft-primary edit-lead-btn" 
                                                data-id="{{ $lead->id }}" 
                                                title="{{ ___('Edit Lead') }}">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        
                                        @if($lead->status !== 'converted')
                                        <a href="{{ route('tenant.crm.leads.convert', $lead->id) }}" class="btn btn-sm btn-soft-success" title="{{ ___('Convert to Customer') }}">
                                            <i class="fas fa-user-check"></i>
                                        </a>
                                        @endif

                                        <button class="btn btn-sm btn-soft-danger btn-delete-lead" 
                                                data-id="{{ $lead->id }}" 
                                                title="{{ ___('Delete Lead') }}">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">{{ ___('No leads found.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($leads->hasPages())
                <div class="card-footer bg-white">
                    {{ $leads->links('pagination::bootstrap-4') }}
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Create Lead Modal -->
<div class="modal fade" id="createLeadModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--radius-lg);">
            <form id="createLeadForm" action="{{ route('tenant.crm.leads.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-primary text-white border-0" style="border-top-left-radius: var(--radius-lg); border-top-right-radius: var(--radius-lg);">
                    <h5 class="modal-title font-weight-bold">{{ ___('Create New Lead') }}</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body p-4">
                    <div class="form-group form-group-modern">
                        <label>{{ ___('Full Name') }} <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-modern" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Email') }}</label>
                            <input type="email" name="email" class="form-control form-control-modern">
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Phone') }}</label>
                            <input type="text" name="phone" class="form-control form-control-modern">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Source') }}</label>
                            <select name="source" class="form-control form-control-modern select2">
                                <option value="">-- {{ ___('Choose') }} --</option>
                                <option value="Social Media">{{ ___('Social Media') }}</option>
                                <option value="Website">{{ ___('Website') }}</option>
                                <option value="Phone Call">{{ ___('Phone Call') }}</option>
                                <option value="Referral">{{ ___('Referral') }}</option>
                                <option value="Walk-in">{{ ___('Walk-in') }}</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Follow-up Date') }}</label>
                            <input type="date" name="next_follow_up_date" class="form-control form-control-modern">
                        </div>
                    </div>
                    <div class="form-group form-group-modern">
                        <label>{{ ___('Notes') }}</label>
                        <textarea name="notes" rows="3" class="form-control form-control-modern"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4">
                    <button type="button" class="btn btn-light px-4" data-dismiss="modal">{{ ___('Cancel') }}</button>
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold btn-submit">
                        <span class="submit-text">{{ ___('Save Lead') }}</span>
                        <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Lead Modal -->
<div class="modal fade" id="editLeadModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--radius-lg);">
            <form id="editLeadForm" action="" method="POST">
                @csrf
                @method('PATCH')
                <div class="modal-header bg-info text-white border-0" style="border-top-left-radius: var(--radius-lg); border-top-right-radius: var(--radius-lg);">
                    <h5 class="modal-title font-weight-bold">{{ ___('Edit Lead') }}</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body p-4">
                    <div class="form-group form-group-modern">
                        <label>{{ ___('Full Name') }} <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="edit_name" class="form-control form-control-modern" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Email') }}</label>
                            <input type="email" name="email" id="edit_email" class="form-control form-control-modern">
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Phone') }}</label>
                            <input type="text" name="phone" id="edit_phone" class="form-control form-control-modern">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Source') }}</label>
                            <select name="source" id="edit_source" class="form-control form-control-modern select2">
                                <option value="">-- {{ ___('Choose') }} --</option>
                                <option value="Social Media">{{ ___('Social Media') }}</option>
                                <option value="Website">{{ ___('Website') }}</option>
                                <option value="Phone Call">{{ ___('Phone Call') }}</option>
                                <option value="Referral">{{ ___('Referral') }}</option>
                                <option value="Walk-in">{{ ___('Walk-in') }}</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Status') }}</label>
                            <select name="status" id="edit_status" class="form-control form-control-modern select2">
                                <option value="new">{{ ___('New') }}</option>
                                <option value="contacted">{{ ___('Contacted') }}</option>
                                <option value="interested">{{ ___('Interested') }}</option>
                                <option value="unqualified">{{ ___('Unqualified') }}</option>
                                <option value="converted">{{ ___('Converted') }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 form-group form-group-modern">
                            <label>{{ ___('Follow-up Date') }}</label>
                            <input type="date" name="next_follow_up_date" id="edit_next_follow_up_date" class="form-control form-control-modern">
                        </div>
                    </div>
                    <div class="form-group form-group-modern">
                        <label>{{ ___('Notes') }}</label>
                        <textarea name="notes" id="edit_notes" rows="3" class="form-control form-control-modern"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4">
                    <button type="button" class="btn btn-light px-4" data-dismiss="modal">{{ ___('Cancel') }}</button>
                    <button type="submit" class="btn btn-info px-4 font-weight-bold btn-submit text-white">
                        <span class="submit-text">{{ ___('Update Lead') }}</span>
                        <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    // Helper to toggle Loading
    function toggleLoading(form, isLoading) {
        const btn = form.find('.btn-submit');
        if (isLoading) {
            btn.attr('disabled', true);
            btn.find('.submit-text').addClass('d-none');
            btn.find('.spinner-border').removeClass('d-none');
        } else {
            btn.attr('disabled', false);
            btn.find('.submit-text').removeClass('d-none');
            btn.find('.spinner-border').addClass('d-none');
        }
    }

    // CREATE Form Submit
    $('#createLeadForm').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        toggleLoading(form, true);

        $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: form.serialize(),
            success: function(response) {
                $('#createLeadModal').modal('hide');
                setTimeout(() => location.reload(), 1000); 
            },
            error: function(xhr) {
                toggleLoading(form, false);
            }
        });
    });

    // OPEN Edit Modal (Using Event Delegation)
    $(document).on('click', '.edit-lead-btn', function() {
        const id = $(this).data('id');
        const editUrl = "{{ route('tenant.crm.leads.edit', ':id') }}".replace(':id', id);
        
        $.get(editUrl, function(lead) {
            $('#edit_name').val(lead.name);
            $('#edit_email').val(lead.email);
            $('#edit_phone').val(lead.phone);
            $('#edit_source').val(lead.source).trigger('change');
            $('#edit_status').val(lead.status).trigger('change');
            $('#edit_next_follow_up_date').val(lead.next_follow_up_date);
            $('#edit_notes').val(lead.notes);
            
            const updateUrl = "{{ route('tenant.crm.leads.update', ':id') }}".replace(':id', id);
            $('#editLeadForm').attr('action', updateUrl);
            $('#editLeadModal').modal('show');
        });
    });

    // UPDATE Form Submit
    $('#editLeadForm').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        toggleLoading(form, true);

        $.ajax({
            url: form.attr('action'),
            method: 'POST', // We use POST because form has @method('PATCH') hidden field
            data: form.serialize(),
            success: function(response) {
                $('#editLeadModal').modal('hide');
                setTimeout(() => location.reload(), 1000); // Give time for Toastr before reload
            },
            error: function(xhr) {
                toggleLoading(form, false);
            }
        });
    });

    // DELETE Lead
    $(document).on('click', '.btn-delete-lead', function() {
        const id = $(this).data('id');
        const url = "{{ route('tenant.crm.leads.destroy', ':id') }}".replace(':id', id);
        const btn = $(this);

        confirmDelete(url, function(response) {
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
            setTimeout(() => location.reload(), 1000);
        });
    });
});
</script>
@endpush
@endsection
