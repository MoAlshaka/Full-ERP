@extends('tenant.layouts.master')

@section('title', ___('POS Terminal'))

@section('content')
<style>
    /* POS Specific Styling for Wow factor */
    .pos-wrapper {
        display: flex;
        height: calc(100vh - 100px);
        gap: 1.5rem;
        overflow: hidden;
    }
    .pos-products {
        flex: 1;
        display: flex;
        flex-direction: column;
        overflow-y: auto;
    }
    .pos-cart {
        width: 400px;
        background: var(--glass-bg);
        border: 1px solid var(--glass-border);
        border-radius: var(--radius-lg);
        display: flex;
        flex-direction: column;
        backdrop-filter: var(--glass-blur);
    }
    .product-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
        gap: 1rem;
        padding: 1rem 0;
    }
    .product-card {
        background: white;
        border-radius: var(--radius-md);
        border: 1px solid rgba(0,0,0,0.05);
        padding: 1rem;
        text-align: center;
        transition: all 0.2s ease;
        cursor: pointer;
        position: relative;
    }
    .product-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.05);
        border-color: var(--primary);
    }
    .product-price {
        color: var(--primary);
        font-weight: bold;
        display: block;
        margin-top: 0.5rem;
    }
    .cart-items {
        flex: 1;
        overflow-y: auto;
        padding: 1rem;
    }
    .cart-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.75rem 0;
        border-bottom: 1px solid rgba(0,0,0,0.05);
    }
    .cart-footer {
        padding: 1.5rem;
        background: rgba(0,0,0,0.02);
        border-radius: 0 0 var(--radius-lg) var(--radius-lg);
    }
    .search-bar-pos {
        background: white;
        border-radius: 50rem;
        padding: 0.5rem 1.5rem;
        border: 1px solid var(--glass-border);
        width: 100%;
    }
</style>

<div class="content animate-fade-in p-0">
    <div class="container-fluid pt-3">
        <div class="pos-wrapper">
            <!-- Left: Products -->
            <div class="pos-products">
                <div class="d-flex gap-2 mb-3 align-items-center">
                    <div class="flex-grow-1">
                        <input type="text" id="posSearch" class="search-bar-pos" placeholder="{{ ___('Search products by name or barcode...') }}" autofocus>
                    </div>
                </div>

                <div class="product-grid" id="productGrid">
                    @foreach($products as $product)
                    <div class="product-card" data-id="{{ $product->id }}" data-name="{{ $product->name }}" data-price="{{ $product->selling_price }}">
                        <div class="product-icon mb-2">
                           <i class="fas fa-box fa-2x text-muted"></i>
                        </div>
                        <h6 class="mb-0 font-weight-bold text-truncate">{{ $product->name }}</h6>
                        <span class="product-price">{{ number_format($product->selling_price, 2) }}</span>
                    </div>
                    @endforeach
                </div>
            </div>

            <!-- Right: Cart -->
            <div class="pos-cart shadow-lg">
                <div class="p-3 border-bottom bg-white" style="border-radius: var(--radius-lg) var(--radius-lg) 0 0;">
                    <select id="posCustomer" class="form-control select2">
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                        @endforeach
                    </select>
                    <select id="posWarehouse" class="form-control select2 mt-2">
                        @foreach($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="cart-items" id="cartContent">
                    <div class="text-center py-5 text-muted opacity-50" id="emptyCart">
                        <i class="fas fa-shopping-cart fa-3x mb-3"></i>
                        <p>{{ ___('Cart is empty') }}</p>
                    </div>
                </div>

                <div class="cart-footer">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">{{ ___('Total Items') }}</span>
                        <span id="cartCount">0</span>
                    </div>
                    <div class="d-flex justify-content-between mb-3 text-primary h4 font-weight-bold">
                        <span>{{ ___('Total') }}</span>
                        <span id="cartTotal">0.00</span>
                    </div>

                    <div class="row">
                        <div class="col-6">
                            <button class="btn btn-outline-success btn-block py-3 font-weight-bold btn-pay" data-method="credit">
                                {{ ___('Credit') }}
                            </button>
                        </div>
                        <div class="col-6">
                            <button class="btn btn-success btn-block py-3 font-weight-bold btn-pay" data-method="cash">
                                {{ ___('Cash') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Settlement Modal -->
<div class="modal fade" id="payModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ ___('Settlement') }}</h5>
            </div>
            <div class="modal-body">
                <div class="text-center h3 mb-4 font-weight-bold text-primary" id="modalFinalTotal">0.00</div>
                <div class="form-group form-group-modern">
                    <label>{{ ___('Paid Amount') }}</label>
                    <input type="number" id="modalPaidAmount" class="form-control form-control-modern form-control-lg text-center" value="0.00" autofocus>
                </div>
                <div class="form-group form-group-modern mt-3">
                    <label>{{ ___('Change') }}</label>
                    <div class="h4 text-center text-success" id="modalChange">0.00</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-success btn-block py-3 h5" id="btnConfirmSale">{{ ___('Complete Sale') }}</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    let cart = [];
    let currentMethod = 'cash';

    // Sound alert placeholder
    const playSuccess = () => {};

    // Product Search
    $('#posSearch').on('input', function() {
        let q = $(this).val();
        $.get("{{ route('tenant.pos.search') }}", {q: q}, function(res) {
            let html = '';
            res.forEach(p => {
                html += `<div class="product-card" data-id="${p.id}" data-name="${p.name}" data-price="${p.selling_price}">
                        <div class="product-icon mb-2"><i class="fas fa-box fa-2x text-muted"></i></div>
                        <h6 class="mb-0 font-weight-bold text-truncate">${p.name}</h6>
                        <span class="product-price">${parseFloat(p.selling_price).toFixed(2)}</span>
                    </div>`;
            });
            $('#productGrid').html(html);
        });
    });

    // Add To Cart
    $(document).on('click', '.product-card', function() {
        let p = {
            id: $(this).data('id'),
            name: $(this).data('name'),
            price: parseFloat($(this).data('price')),
            qty: 1
        };

        let existing = cart.find(i => i.id === p.id);
        if (existing) {
            existing.qty++;
        } else {
            cart.push(p);
        }
        renderCart();
    });

    function renderCart() {
        if(cart.length === 0) {
            $('#emptyCart').show();
            $('#cartContent .cart-item').remove();
            $('#cartTotal').text('0.00');
            $('#cartCount').text('0');
            return;
        }
        $('#emptyCart').hide();
        let html = '';
        let total = 0;
        let count = 0;
        
        cart.forEach((i, idx) => {
            let sub = i.qty * i.price;
            total += sub;
            count += i.qty;
            html += `<div class="cart-item">
                <div style="flex:1">
                    <div class="font-weight-bold">${i.name}</div>
                    <small class="text-muted">${i.price.toFixed(2)} x ${i.qty}</small>
                </div>
                <div class="font-weight-bold mr-3">${sub.toFixed(2)}</div>
                <button class="btn btn-sm btn-light text-danger btn-remove" data-idx="${idx}"><i class="fas fa-times"></i></button>
            </div>`;
        });
        
        $('#cartContent .cart-item').remove();
        $('#cartContent').append(html);
        $('#cartTotal').text(total.toFixed(2));
        $('#cartLimit').text(total.toFixed(2));
        $('#cartCount').text(count);
    }

    $(document).on('click', '.btn-remove', function() {
        cart.splice($(this).data('idx'), 1);
        renderCart();
    });

    // Pay Actions
    $('.btn-pay').click(function() {
        if(cart.length === 0) return toastr.error("{{ ___('Cart is empty') }}");
        currentMethod = $(this).data('method');
        let total = parseFloat($('#cartTotal').text());
        
        $('#modalFinalTotal').text(total.toFixed(2));
        $('#modalPaidAmount').val(currentMethod === 'cash' ? total.toFixed(2) : 0);
        $('#modalChange').text('0.00');
        $('#payModal').modal('show');
    });

    $('#modalPaidAmount').on('input', function() {
        let total = parseFloat($('#cartTotal').text());
        let paid = parseFloat($(this).val()) || 0;
        $('#modalChange').text(Math.max(0, paid - total).toFixed(2));
    });

    // Final Store
    $('#btnConfirmSale').click(function() {
        let data = {
            customer_id: $('#posCustomer').val(),
            warehouse_id: $('#posWarehouse').val(),
            payment_method: currentMethod,
            items: cart,
            paid_amount: $('#modalPaidAmount').val(),
            _token: "{{ csrf_token() }}"
        };

        $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

        $.ajax({
            url: "{{ route('tenant.pos.store') }}",
            type: 'POST',
            data: data,
            success: function(res) {
                $('#payModal').modal('hide');
                toastr.success(res.message);
                cart = [];
                renderCart();
                $('#btnConfirmSale').prop('disabled', false).text("{{ ___('Complete Sale') }}");
                // Here we could trigger a receipt print
            },
            error: function(xhr) {
                $('#btnConfirmSale').prop('disabled', false).text("{{ ___('Complete Sale') }}");
                toastr.error(xhr.responseJSON?.message || "{{ ___('Error') }}");
            }
        });
    });
});
</script>
@endpush
