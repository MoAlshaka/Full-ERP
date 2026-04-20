@extends('tenant.layouts.master')

@section('title', ___('New Voucher'))

@section('page_title', ___('New Voucher'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.vouchers.index') }}">{{ ___('Vouchers') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Create') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-md-9">
                <form id="voucherForm">
                    @csrf
                    <div class="card card-modern">
                        <div class="card-body">
                            <!-- Type & Date -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group form-group-modern">
                                        <label>{{ ___('Voucher Type') }} <span class="text-danger">*</span></label>
                                        <div class="btn-group btn-group-toggle d-flex" data-toggle="buttons">
                                            <label class="btn btn-outline-success active flex-fill">
                                                <input type="radio" name="type" value="receipt" checked> <i class="fas fa-arrow-down mr-1"></i> {{ ___('Receipt (قبض)') }}
                                            </label>
                                            <label class="btn btn-outline-danger flex-fill">
                                                <input type="radio" name="type" value="payment"> <i class="fas fa-arrow-up mr-1"></i> {{ ___('Payment (صرف)') }}
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group form-group-modern">
                                        <label>{{ ___('Date') }} <span class="text-danger">*</span></label>
                                        <input type="date" name="date" class="form-control form-control-modern" value="{{ date('Y-m-d') }}" required>
                                    </div>
                                </div>
                            </div>

                            <hr class="my-4">

                            <!-- Safe & Amount -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group form-group-modern">
                                        <label>{{ ___('Safe / Bank (From/To)') }} <span class="text-danger">*</span></label>
                                        <select name="safe_account_id" class="form-control form-control-modern select2" required>
                                            <option value="">-- {{ ___('Choose Safe') }} --</option>
                                            @foreach($safes as $safe)
                                                <option value="{{ $safe->id }}">{{ $safe->code }} - {{ $safe->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group form-group-modern">
                                        <label>{{ ___('Amount') }} <span class="text-danger">*</span></label>
                                        <input type="number" step="0.001" name="amount" class="form-control form-control-modern form-control-lg" placeholder="0.000" required>
                                    </div>
                                </div>
                            </div>

                            <hr class="my-4">

                            <!-- Target Entity -->
                            <div class="form-group form-group-modern">
                                <label>{{ ___('Transaction Target') }} <span class="text-danger">*</span></label>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="custom-control custom-radio custom-control-inline">
                                            <input type="radio" id="targetCust" name="target_type" value="customer" class="custom-control-input" checked>
                                            <label class="custom-control-label" for="targetCust">{{ ___('Customer') }}</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="custom-control custom-radio custom-control-inline">
                                            <input type="radio" id="targetSupp" name="target_type" value="supplier" class="custom-control-input">
                                            <label class="custom-control-label" for="targetSupp">{{ ___('Supplier') }}</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="custom-control custom-radio custom-control-inline">
                                            <input type="radio" id="targetOther" name="target_type" value="other" class="custom-control-input">
                                            <label class="custom-control-label" for="targetOther">{{ ___('General Account') }}</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div id="customer_group" class="target-group">
                                <div class="form-group form-group-modern">
                                    <select name="customer_id" class="form-control form-control-modern select2">
                                        <option value="">-- {{ ___('Select Customer') }} --</option>
                                        @foreach($customers as $c)
                                            <option value="{{ $c->id }}">{{ $c->name }} ({{ ___('Balance:') }} {{ number_format($c->current_balance, 3) }})</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div id="supplier_group" class="target-group d-none">
                                <div class="form-group form-group-modern">
                                    <select name="supplier_id" class="form-control form-control-modern select2">
                                        <option value="">-- {{ ___('Select Supplier') }} --</option>
                                        @foreach($suppliers as $s)
                                            <option value="{{ $s->id }}">{{ $s->name }} ({{ ___('Balance:') }} {{ number_format($s->current_balance, 3) }})</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div id="other_group" class="target-group d-none">
                                <div class="form-group form-group-modern">
                                    <select name="other_account_id" class="form-control form-control-modern select2">
                                        <option value="">-- {{ ___('Select Account') }} --</option>
                                        @foreach($otherAccounts as $acc)
                                            <option value="{{ $acc->id }}">{{ $acc->code }} - {{ $acc->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="form-group form-group-modern">
                                <label>{{ ___('Notes / Description') }}</label>
                                <textarea name="notes" rows="3" class="form-control form-control-modern" placeholder="{{ ___('Optional details...') }}"></textarea>
                            </div>
                        </div>
                        <div class="card-footer bg-white border-top-0 d-flex justify-content-between">
                            <button type="submit" class="btn btn-primary px-5 py-2 font-weight-bold" id="btnSave">
                                <i class="fas fa-check-circle mr-1"></i> {{ ___('Process Voucher') }}
                            </button>
                            <a href="{{ route('tenant.vouchers.index') }}" class="btn btn-light px-5 py-2">{{ ___('Cancel') }}</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    $('input[name="target_type"]').change(function() {
        $('.target-group').addClass('d-none');
        $(`#${$(this).val()}_group`).removeClass('d-none');
    });

    $('#voucherForm').on('submit', function(e) {
        e.preventDefault();
        let btn = $('#btnSave');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

        $.ajax({
            url: "{{ route('tenant.vouchers.store') }}",
            type: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                toastr.success(res.message);
                if(confirm("{{ ___('Would you like to print this voucher?') }}")) {
                    window.open(res.print_url, '_blank');
                }
                setTimeout(() => window.location.href = res.redirect, 1000);
            },
            error: function(xhr) {
                btn.prop('disabled', false).html('<i class="fas fa-check-circle mr-1"></i> {{ ___('Process Voucher') }}');
                toastr.error(xhr.responseJSON?.message || "{{ ___('Error occurred.') }}");
            }
        });
    });
});
</script>
@endpush
