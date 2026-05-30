@extends('tenant.layouts.master')

@section('title', ___('Record Expense'))
@section('page_title', ___('Record Expense'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('Accounting') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('tenant.expenses.index') }}">{{ ___('Expenses') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Record Expense') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card card-modern">
                    <div class="card-header border-0 bg-transparent py-3">
                        <h5 class="card-title font-weight-bold mb-0">{{ ___('Expense Details') }}</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('tenant.expenses.store') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            
                            <div class="row">
                                <div class="col-md-6 form-group-modern mb-3">
                                    <label>{{ ___('Reference No.') }} <span class="text-danger">*</span></label>
                                    <input type="text" name="reference_number" class="form-control form-control-modern" value="{{ old('reference_number', $refNumber) }}" required>
                                    @error('reference_number') <span class="text-danger small">{{ $message }}</span> @enderror
                                </div>
                                
                                <div class="col-md-6 form-group-modern mb-3">
                                    <label>{{ ___('Date') }} <span class="text-danger">*</span></label>
                                    <input type="date" name="date" class="form-control form-control-modern" value="{{ old('date', date('Y-m-d')) }}" required>
                                    @error('date') <span class="text-danger small">{{ $message }}</span> @enderror
                                </div>

                                <div class="col-md-6 form-group-modern mb-3">
                                    <label>{{ ___('Expense Category') }} <span class="text-danger">*</span></label>
                                    <select name="expense_category_id" class="form-control form-control-modern select2" required>
                                        <option value="">-- {{ ___('Select Category') }} --</option>
                                        @foreach($categories as $category)
                                            <option value="{{ $category->id }}" {{ old('expense_category_id') == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('expense_category_id') <span class="text-danger small">{{ $message }}</span> @enderror
                                </div>

                                <div class="col-md-6 form-group-modern mb-3">
                                    <label>{{ ___('Amount') }} <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">$</span>
                                        </div>
                                        <input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-modern" value="{{ old('amount') }}" required>
                                    </div>
                                    @error('amount') <span class="text-danger small">{{ $message }}</span> @enderror
                                </div>

                                <div class="col-md-6 form-group-modern mb-3">
                                    <label>{{ ___('Payment Method') }}</label>
                                    <select name="payment_method" class="form-control form-control-modern select2">
                                        <option value="Cash" {{ old('payment_method') == 'Cash' ? 'selected' : '' }}>{{ ___('Cash') }}</option>
                                        <option value="Bank Transfer" {{ old('payment_method') == 'Bank Transfer' ? 'selected' : '' }}>{{ ___('Bank Transfer') }}</option>
                                        <option value="Credit Card" {{ old('payment_method') == 'Credit Card' ? 'selected' : '' }}>{{ ___('Credit Card') }}</option>
                                        <option value="Cheque" {{ old('payment_method') == 'Cheque' ? 'selected' : '' }}>{{ ___('Cheque') }}</option>
                                    </select>
                                    @error('payment_method') <span class="text-danger small">{{ $message }}</span> @enderror
                                </div>

                                <div class="col-md-6 form-group-modern mb-3">
                                    <label>{{ ___('Attachment / Receipt') }} <span class="text-muted small">({{ ___('Optional') }})</span></label>
                                    <input type="file" name="attachment" class="form-control form-control-modern" accept=".pdf,.jpg,.jpeg,.png">
                                    @error('attachment') <span class="text-danger small">{{ $message }}</span> @enderror
                                </div>

                                <div class="col-md-12 form-group-modern mb-4">
                                    <label>{{ ___('Notes / Description') }}</label>
                                    <textarea name="notes" class="form-control form-control-modern" rows="3" placeholder="{{ ___('Details about this expense...') }}">{{ old('notes') }}</textarea>
                                    @error('notes') <span class="text-danger small">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <div class="d-flex justify-content-end gap-2 mt-2">
                                <a href="{{ route('tenant.expenses.index') }}" class="btn btn-light" style="border-radius: 50rem;">
                                    {{ ___('Cancel') }}
                                </a>
                                <button type="submit" class="btn btn-modern-primary ml-2">
                                    <i class="fas fa-save"></i> {{ ___('Save Expense') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
