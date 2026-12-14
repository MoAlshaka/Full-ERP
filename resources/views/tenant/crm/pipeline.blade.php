@extends('tenant.layouts.master')

@section('title', ___('Sales Pipeline'))

@push('styles')
<style>
    .kanban-board {
        display: flex;
        overflow-x: auto;
        padding: 20px 0;
        min-height: calc(100vh - 200px);
    }
    .kanban-column {
        min-width: 320px;
        width: 320px;
        margin-right: 20px;
        background: rgba(0, 0, 0, 0.03);
        border-radius: 12px;
        display: flex;
        flex-direction: column;
        max-height: 100%;
    }
    .kanban-column-header {
        padding: 15px 20px;
        font-weight: 700;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 2px solid rgba(0, 0, 0, 0.05);
    }
    .kanban-cards {
        padding: 15px;
        flex-grow: 1;
        overflow-y: auto;
    }
    .kanban-card {
        background: #fff;
        border-radius: 10px;
        padding: 15px;
        margin-bottom: 15px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.02);
        border: 1px solid rgba(0, 0, 0, 0.05);
        cursor: grab;
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .kanban-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 15px rgba(0, 0, 0, 0.05);
    }
    .kanban-card:active { cursor: grabbing; }
    .kanban-card .title { font-weight: 600; font-size: 1rem; margin-bottom: 8px; display: block; }
    .kanban-card .value { font-weight: 700; color: var(--primary); font-size: 1.1rem; }
    .kanban-card .footer { margin-top: 15px; display: flex; justify-content: space-between; align-items: center; font-size: 0.85rem; color: #777; }
    
    .status-badge { height: 8px; width: 40px; border-radius: 4px; margin-bottom: 10px; }
    .bg-new { background: #6c757d; }
    .bg-contacted { background: #17a2b8; }
    .bg-negotiation { background: #ffc107; }
    .bg-won { background: #28a745; }
    .bg-lost { background: #dc3545; }

    .probability-bar { height: 4px; background: #eee; border-radius: 2px; margin: 10px 0; overflow: hidden; }
    .probability-fill { height: 100%; background: var(--primary); }
</style>
@endpush

@section('page_title', ___('Sales Pipeline (Kanban)'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('CRM') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Pipeline') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="mb-4">
            @can('manage deals')
            <button class="btn btn-modern-primary" data-toggle="modal" data-target="#addDealModal">
                <i class="fas fa-plus mr-1"></i> {{ ___('Add New Deal') }}
            </button>
            @endcan
        </div>

        <div class="kanban-board">
            @foreach($stages as $key => $label)
            <div class="kanban-column" data-stage="{{ $key }}">
                <div class="kanban-column-header">
                    <span>{{ $label }}</span>
                    <span class="badge badge-pill badge-light">{{ $deals->where('stage', $key)->count() }}</span>
                </div>
                <div class="kanban-cards" id="list-{{ $key }}">
                    @foreach($deals->where('stage', $key) as $deal)
                    <div class="kanban-card" data-id="{{ $deal->id }}">
                        <div class="status-badge bg-{{ $key }}"></div>
                        <span class="title">{{ $deal->title }}</span>
                        <div class="value">{{ number_format($deal->value, 2) }} {{ tenantCurrency() }}</div>
                        
                        <div class="probability-container">
                            <div class="d-flex justify-content-between small text-muted mb-1">
                                <span>{{ ___('Probability') }}</span>
                                <span>{{ $deal->probability }}%</span>
                            </div>
                            <div class="probability-bar">
                                <div class="probability-fill" style="width: {{ $deal->probability }}%;"></div>
                            </div>
                        </div>

                        <div class="footer">
                            <span><i class="fas fa-user-circle mr-1"></i> {{ $deal->lead ? $deal->lead->name : ($deal->customer ? $deal->customer->name : '---') }}</span>
                            @if($deal->closing_date)
                                <span><i class="far fa-clock mr-1"></i> {{ $deal->closing_date }}</span>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>

<!-- Add Deal Modal -->
<div class="modal fade" id="addDealModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0">
            <form action="{{ route('tenant.crm.deals.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-dark text-white border-0">
                    <h5 class="modal-title font-weight-bold">{{ ___('Add Opportunity') }}</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body p-4">
                    <div class="form-group form-group-modern">
                        <label>{{ ___('Deal Title') }} <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control form-control-modern" placeholder="e.g. Annual Service Contract" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Value') }} <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="value" class="form-control form-control-modern" value="0.00" required>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Probability %') }}</label>
                            <input type="number" name="probability" class="form-control form-control-modern" value="10">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Stage') }}</label>
                            <select name="stage" class="form-control form-control-modern select2">
                                @foreach($stages as $k => $v)
                                    <option value="{{ $k }}">{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Closing Date') }}</label>
                            <input type="date" name="closing_date" class="form-control form-control-modern">
                        </div>
                    </div>
                    <div class="form-group form-group-modern">
                        <label>{{ ___('Link to Lead (Optional)') }}</label>
                        <select name="lead_id" class="form-control form-control-modern select2">
                            <option value="">-- {{ ___('Choose') }} --</option>
                            @foreach($leads as $lead)
                                <option value="{{ $lead->id }}">{{ $lead->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4">
                    <button type="button" class="btn btn-light px-4" data-dismiss="modal">{{ ___('Cancel') }}</button>
                    <button type="submit" class="btn btn-dark px-4 font-weight-bold">{{ ___('Save Deal') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.14.0/Sortable.min.js"></script>
<script>
$(function() {
    const stages = @json(array_keys($stages));
    
    stages.forEach(stage => {
        new Sortable(document.getElementById('list-' + stage), {
            group: 'pipeline',
            animation: 150,
            ghostClass: 'bg-light',
            onEnd: function (evt) {
                let dealId = evt.item.getAttribute('data-id');
                let newStage = evt.to.parentElement.getAttribute('data-stage');
                
                // Update stage via AJAX
                $.ajax({
                    url: `/crm/deals/${dealId}/stage`,
                    type: 'PATCH',
                    data: {
                        _token: '{{ csrf_token() }}',
                        stage: newStage
                    },
                    success: function() {
                        toastr.success("{{ ___('Stage updated') }}");
                        // Refresh UI logic if needed
                        location.reload();
                    }
                });
            }
        });
    });
});
</script>
@endpush
