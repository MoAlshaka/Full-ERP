@extends('tenant.layouts.master')

@section('title', ___('New Journal Entry'))
@section('page_title', ___('New Journal Entry'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.journal.index') }}">{{ ___('Journal Entries') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('New Entry') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <form action="{{ route('tenant.journal.store') }}" method="POST" id="journalForm">
            @csrf
            <div class="row">
                <!-- Left: Entry Header + Lines -->
                <div class="col-md-9">
                    <div class="card card-modern">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4 form-group form-group-modern">
                                    <label>{{ ___('Date') }} <span class="text-danger">*</span></label>
                                    <input type="date" name="date" class="form-control form-control-modern" value="{{ date('Y-m-d') }}" required>
                                </div>
                                <div class="col-md-4 form-group form-group-modern">
                                    <label>{{ ___('Reference No.') }}</label>
                                    <input type="text" name="reference_no" class="form-control form-control-modern" placeholder="JV-001">
                                </div>
                                <div class="col-md-4 form-group form-group-modern">
                                    <label>{{ ___('Description') }} <span class="text-danger">*</span></label>
                                    <input type="text" name="description" class="form-control form-control-modern" placeholder="{{ ___('Entry description...') }}" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Lines Table -->
                    <div class="card card-modern mt-4">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h5 class="card-title font-weight-bold mb-0">{{ ___('Journal Lines') }}</h5>
                            <button type="button" class="btn btn-outline-info btn-sm" id="btnAddLine" style="border-radius: 50rem;">
                                <i class="fas fa-plus mr-1"></i> {{ ___('Add Line') }}
                            </button>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-bordered mb-0" id="linesTable">
                                    <thead class="bg-light">
                                        <tr>
                                            <th style="min-width: 280px;">{{ ___('Account') }}</th>
                                            <th style="min-width: 180px;">{{ ___('Cost Center') }}</th>
                                            <th style="width: 160px;">{{ ___('Debit') }}</th>
                                            <th style="width: 160px;">{{ ___('Credit') }}</th>
                                            <th style="min-width: 180px;">{{ ___('Memo') }}</th>
                                            <th style="width: 50px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="linesBody">
                                        @for($i = 0; $i < 2; $i++)
                                        <tr class="line-row">
                                            <td>
                                                <select name="lines[{{ $i }}][account_id]" class="form-control form-control-modern select2-account" required>
                                                    <option value="">-- {{ ___('Account') }} --</option>
                                                    @foreach($accounts as $account)
                                                        <option value="{{ $account->id }}">{{ $account->code }} - {{ $account->name }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td>
                                                <select name="lines[{{ $i }}][cost_center_id]" class="form-control form-control-modern select2-cc">
                                                    <option value="">-</option>
                                                    @foreach($costCenters as $cc)
                                                        <option value="{{ $cc->id }}">{{ $cc->name }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td>
                                                <input type="number" step="0.01" min="0" name="lines[{{ $i }}][debit]" class="form-control form-control-modern debit-input" value="" placeholder="0.00">
                                            </td>
                                            <td>
                                                <input type="number" step="0.01" min="0" name="lines[{{ $i }}][credit]" class="form-control form-control-modern credit-input" value="" placeholder="0.00">
                                            </td>
                                            <td>
                                                <input type="text" name="lines[{{ $i }}][description]" class="form-control form-control-modern" placeholder="{{ ___('Memo...') }}">
                                            </td>
                                            <td class="text-center align-middle">
                                                <button type="button" class="btn btn-link text-danger p-0 btn-remove-line" style="{{ $i < 2 ? 'display:none;' : '' }}"><i class="fas fa-trash"></i></button>
                                            </td>
                                        </tr>
                                        @endfor
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Summary -->
                <div class="col-md-3">
                    <div class="card card-modern sticky-top" style="top: 20px;">
                        <div class="card-body">
                            <h6 class="font-weight-bold mb-3">{{ ___('Balance Check') }}</h6>

                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">{{ ___('Total Debit') }}</span>
                                <span class="font-weight-bold text-success" id="totalDebit">0.00</span>
                            </div>
                            <div class="d-flex justify-content-between mb-3">
                                <span class="text-muted">{{ ___('Total Credit') }}</span>
                                <span class="font-weight-bold text-primary" id="totalCredit">0.00</span>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between mb-4">
                                <span class="font-weight-bold">{{ ___('Difference') }}</span>
                                <span class="font-weight-bold" id="diffAmount">0.00</span>
                            </div>

                            <div id="balanceStatus" class="alert alert-warning text-center py-2" style="border-radius: var(--radius-md); display: none;">
                                <i class="fas fa-exclamation-triangle"></i> {{ ___('Not balanced') }}
                            </div>
                            <div id="balanceOK" class="alert alert-success text-center py-2" style="border-radius: var(--radius-md); display: none;">
                                <i class="fas fa-check-circle"></i> {{ ___('Balanced!') }}
                            </div>

                            <button type="submit" class="btn btn-success btn-block mt-3 font-weight-bold" id="btnSave">
                                <i class="fas fa-save mr-1"></i> {{ ___('Post Entry') }}
                            </button>
                            <a href="{{ route('tenant.journal.index') }}" class="btn btn-light btn-block">{{ ___('Cancel') }}</a>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    let lineIndex = 2;

    // Build account options HTML once
    const accountOptions = `{!! collect($accounts)->map(fn($a) => '<option value="'.$a->id.'">'.$a->code.' - '.htmlspecialchars($a->name, ENT_QUOTES).'</option>')->join('') !!}`;
    const ccOptions = `{!! collect($costCenters)->map(fn($c) => '<option value="'.$c->id.'">'.htmlspecialchars($c->name, ENT_QUOTES).'</option>')->join('') !!}`;

    function initSelect2(row) {
        row.find('.select2-account').select2({ theme: 'bootstrap4', width: '100%', placeholder: '-- {{ ___("Account") }} --' });
        row.find('.select2-cc').select2({ theme: 'bootstrap4', width: '100%', allowClear: true, placeholder: '-' });
    }

    // Initialize existing rows
    $('#linesBody .line-row').each(function() {
        initSelect2($(this));
    });

    // Add Line
    $('#btnAddLine').click(function() {
        let row = `<tr class="line-row">
            <td><select name="lines[${lineIndex}][account_id]" class="form-control form-control-modern select2-account" required>
                <option value=""></option>${accountOptions}</select></td>
            <td><select name="lines[${lineIndex}][cost_center_id]" class="form-control form-control-modern select2-cc">
                <option value=""></option>${ccOptions}</select></td>
            <td><input type="number" step="0.01" min="0" name="lines[${lineIndex}][debit]" class="form-control form-control-modern debit-input" placeholder="0.00"></td>
            <td><input type="number" step="0.01" min="0" name="lines[${lineIndex}][credit]" class="form-control form-control-modern credit-input" placeholder="0.00"></td>
            <td><input type="text" name="lines[${lineIndex}][description]" class="form-control form-control-modern" placeholder="{{ ___('Memo...') }}"></td>
            <td class="text-center align-middle"><button type="button" class="btn btn-link text-danger p-0 btn-remove-line"><i class="fas fa-trash"></i></button></td>
        </tr>`;
        let newRow = $(row);
        $('#linesBody').append(newRow);
        initSelect2(newRow);
        lineIndex++;
    });

    // Remove Line
    $(document).on('click', '.btn-remove-line', function() {
        if ($('.line-row').length <= 2) return;
        $(this).closest('tr').remove();
        calcTotals();
    });

    // Mutual Exclusivity: entering debit clears credit
    $(document).on('input', '.debit-input', function() {
        if (parseFloat($(this).val()) > 0) {
            $(this).closest('tr').find('.credit-input').val('');
        }
        calcTotals();
    });

    $(document).on('input', '.credit-input', function() {
        if (parseFloat($(this).val()) > 0) {
            $(this).closest('tr').find('.debit-input').val('');
        }
        calcTotals();
    });

    function calcTotals() {
        let totalD = 0, totalC = 0;
        $('.debit-input').each(function() { totalD += parseFloat($(this).val()) || 0; });
        $('.credit-input').each(function() { totalC += parseFloat($(this).val()) || 0; });
        let diff = Math.abs(totalD - totalC);

        $('#totalDebit').text(totalD.toFixed(2));
        $('#totalCredit').text(totalC.toFixed(2));
        $('#diffAmount').text(diff.toFixed(2)).toggleClass('text-danger', diff > 0.001).toggleClass('text-success', diff <= 0.001);

        if (totalD === 0 && totalC === 0) {
            $('#balanceStatus, #balanceOK').hide();
        } else if (diff <= 0.001) {
            $('#balanceStatus').hide();
            $('#balanceOK').show();
        } else {
            $('#balanceOK').hide();
            $('#balanceStatus').show();
        }
    }

    // Block submit if not balanced
    $('#journalForm').on('submit', function(e) {
        let totalD = parseFloat($('#totalDebit').text()) || 0;
        let totalC = parseFloat($('#totalCredit').text()) || 0;
        if (Math.abs(totalD - totalC) > 0.001) {
            e.preventDefault();
            toastr.error("{{ ___('Cannot post: Entry is not balanced!') }}");
        }
    });
});
</script>
@endpush
