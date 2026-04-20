<li>
    <div class="coa-item {{ $account->is_group ? 'coa-group' : '' }}">
        <div>
            <span class="coa-code text-muted">{{ $account->code }}</span>
            <span class="account-name">{{ $account->name }}</span>
            @if($account->is_group)
                <span class="badge badge-soft-primary ml-2 px-2" style="font-size: 0.7rem;">{{ ___('Group') }}</span>
            @endif
        </div>
        <div>
            <span class="badge badge-pill badge-light small px-2">{{ strtoupper($account->type) }}</span>
            @if(!$account->is_group)
                <a href="{{ route('tenant.accounting.ledger', ['account_id' => $account->id]) }}" class="btn btn-sm btn-link text-info p-0 ml-2" title="{{ ___('View Ledger') }}">
                    <i class="fas fa-book"></i>
                </a>
            @endif
        </div>
    </div>
    @if($account->children->count() > 0)
        <ul>
            @foreach($account->children as $child)
                @include('tenant.accounting._coa_item', ['account' => $child])
            @endforeach
        </ul>
    @endif
</li>
