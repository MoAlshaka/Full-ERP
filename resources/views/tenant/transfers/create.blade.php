@extends('tenant.layouts.master')

@section('title', ___('New Money Transfer'))

@section('page_title', ___('Internal Money Transfer'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.money-transfers.index') }}">{{ ___('Transfers') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('New') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card card-modern">
                    <form action="{{ route('tenant.money-transfers.store') }}" method="POST">
                        @csrf
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 form-group form-group-modern">
                                    <label>{{ ___('Date') }} <span class="text-danger">*</span></label>
                                    <input type="date" name="date" class="form-control form-control-modern" value="{{ date('Y-m-d') }}" required>
                                </div>
                                <div class="col-md-6 form-group form-group-modern">
                                    <label>{{ ___('Amount') }} <span class="text-danger">*</span></label>
                                    <input type="number" step="0.001" name="amount" class="form-control form-control-modern" placeholder="0.000" required>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 form-group form-group-modern">
                                    <label>{{ ___('Source Account (From)') }} <span class="text-danger">*</span></label>
                                    <select name="from_account_id" class="form-control form-control-modern select2" required>
                                        <option value="">-- {{ ___('Choose Source') }} --</option>
                                        @foreach($safes as $safe)
                                            <option value="{{ $safe->id }}">{{ $safe->code }} - {{ $safe->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6 form-group form-group-modern">
                                    <label>{{ ___('Destination Account (To)') }} <span class="text-danger">*</span></label>
                                    <select name="to_account_id" class="form-control form-control-modern select2" required>
                                        <option value="">-- {{ ___('Choose Destination') }} --</option>
                                        @foreach($safes as $safe)
                                            <option value="{{ $safe->id }}">{{ $safe->code }} - {{ $safe->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="form-group form-group-modern">
                                <label>{{ ___('Notes') }}</label>
                                <textarea name="notes" rows="3" class="form-control form-control-modern" placeholder="{{ ___('Optional notes...') }}"></textarea>
                            </div>
                        </div>
                        <div class="card-footer bg-white border-top-0">
                            <button type="submit" class="btn btn-primary px-5 py-2 font-weight-bold">
                                <i class="fas fa-check-circle mr-1"></i> {{ ___('Complete Transfer') }}
                            </button>
                            <a href="{{ route('tenant.money-transfers.index') }}" class="btn btn-light px-5 py-2">{{ ___('Cancel') }}</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
