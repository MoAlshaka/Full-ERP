@extends('tenant.layouts.master')

@section('title', ___('Chart of Accounts'))

@section('page_title', ___('Chart of Accounts'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('Accounting') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('COA') }}</li>
@endsection

@section('content')
<style>
    .coa-tree ul {
        list-style: none;
        padding-left: 2rem;
    }
    .coa-tree > ul {
        padding-left: 0;
    }
    .coa-item {
        padding: 0.5rem 1rem;
        background: white;
        border: 1px solid var(--glass-border);
        border-radius: var(--radius-md);
        margin-bottom: 0.5rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: all 0.2s ease;
    }
    .coa-item:hover {
        background: rgba(0,0,0,0.02);
    }
    .coa-group {
        font-weight: bold;
        color: var(--primary);
        background: rgba(0,0,0,0.03);
    }
    .coa-code {
        font-family: monospace;
        background: #f8f9fa;
        padding: 0.2rem 0.5rem;
        border-radius: 4px;
        margin-right: 0.5rem;
    }
</style>

<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="card card-modern">
            <div class="card-header bg-white">
                <h5 class="card-title font-weight-bold mb-0">{{ ___('Accounting Structure') }}</h5>
            </div>
            <div class="card-body">
                <div class="coa-tree">
                    <ul>
                        @foreach($accounts as $account)
                            @include('tenant.accounting._coa_item', ['account' => $account])
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
