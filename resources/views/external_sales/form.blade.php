@push('title')
    {{ $sale ? 'Edit External Sale' : 'Record External Sale' }}
@endpush

@php
    $isEdit = $sale !== null;
    $selectedPlatformId = old('sales_platform_id', $sale?->sales_platform_id);
    $selectedProductId = old('product_id', $sale?->product_id);
    $selectedVariantId = old('product_variant_id', $sale?->product_variant_id);
    $quantity = old('quantity', $sale?->quantity ?? 1);
    $unitPrice = old('unit_price', $sale ? number_format((float) $sale->unit_price, 2, '.', '') : '');
    $soldAt = old('sold_at', $sale?->sold_at?->format('Y-m-d') ?? now()->format('Y-m-d'));
    $externalOrderRef = old('external_order_ref', $sale?->external_order_ref);
    $notes = old('notes', $sale?->notes);
@endphp

<x-app-layout>

    <div class="adm-page">
        <header class="adm-page-head">
            <div>
                <h1 class="adm-page-title">{{ $isEdit ? 'Edit External Sale' : 'Record External Sale' }}</h1>
                <p class="adm-page-sub">
                    {{ $isEdit ? 'Updating this entry will automatically re-sync product inventory.' : 'Record a sale made on another online marketplace and automatically deduct stock.' }}
                </p>
            </div>
            <div class="adm-page-actions">
                <a href="{{ route('external-sales.index') }}" class="btn btn-secondary">
                    <i class="bx bx-arrow-back me-1" aria-hidden="true"></i>Back to External Sales
                </a>
            </div>
        </header>

        @if ($platforms->isEmpty())
            <div class="alert alert-warning">
                No active sales platforms are configured yet.
                @can('view_sales_platform_management')
                    <a href="{{ route('sales-platforms.index') }}" class="alert-link">Configure sales platforms first</a>.
                @endcan
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="card adm-panel">
            <form method="POST" action="{{ $isEdit ? route('external-sales.update', $sale) : route('external-sales.store') }}">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="sales_platform_id">Sales Platform <span class="text-danger">*</span></label>
                        <select id="sales_platform_id" name="sales_platform_id" class="form-select" required>
                            <option value="">Select platform...</option>
                            @foreach ($platforms as $platform)
                                <option value="{{ $platform->id }}" @selected((string) $selectedPlatformId === (string) $platform->id)>
                                    {{ $platform->name }}@unless($platform->is_active) (Disabled) @endunless
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="sold_at">Sale Date <span class="text-danger">*</span></label>
                        <input type="date" id="sold_at" name="sold_at" class="form-control" value="{{ $soldAt }}" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="product_id">Product <span class="text-danger">*</span></label>
                        <select id="product_id" name="product_id" class="form-select" required>
                            <option value="">Select product...</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}" @selected((string) $selectedProductId === (string) $product->id)>
                                    {{ $product->name }} (Stock: {{ (int) $product->available_qty }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6" id="variant_group" style="display: none;">
                        <label class="form-label" for="product_variant_id">Variant <span class="text-danger">*</span></label>
                        <select id="product_variant_id" name="product_variant_id" class="form-select">
                            <option value="">Select variant...</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label" for="quantity">Quantity Sold <span class="text-danger">*</span></label>
                        <input type="number" id="quantity" name="quantity" class="form-control" min="1" step="1" value="{{ $quantity }}" required>
                        <div class="form-text" id="stock_hint">Select a product to view available stock.</div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label" for="unit_price">Unit Selling Price ({{ $currency->code }})</label>
                        <input type="number" id="unit_price" name="unit_price" class="form-control" min="0" step="0.01" value="{{ $unitPrice }}" placeholder="Auto from product price">
                        <div class="form-text">Leave blank to use current store selling price.</div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Estimated Total ({{ $currency->code }})</label>
                        <div class="form-control bg-light fw-semibold" id="total_preview">0.00</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="external_order_ref">External Order ID / Reference</label>
                        <input type="text" id="external_order_ref" name="external_order_ref" class="form-control" maxlength="120" value="{{ $externalOrderRef }}" placeholder="e.g., AMZ-114-5829103 or DRZ-99812">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="notes">Notes</label>
                        <input type="text" id="notes" name="notes" class="form-control" maxlength="1000" value="{{ $notes }}" placeholder="Optional remarks">
                    </div>
                </div>

                <div class="alert alert-info mt-4 mb-0 d-flex align-items-center gap-2">
                    <i class="bx bx-info-circle fs-5"></i>
                    <span>
                        {{ $isEdit
                            ? 'Saving changes will restore the previously deducted quantity and deduct the updated quantity from inventory.'
                            : 'Saving this record will automatically deduct the sold quantity from your product inventory.' }}
                    </span>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="{{ route('external-sales.index') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary" @disabled($platforms->isEmpty())>
                        <i class="bx bx-save me-1"></i>{{ $isEdit ? 'Update Sale & Sync Stock' : 'Save Sale & Deduct Stock' }}
                    </button>
                </div>
            </form>
        </section>
    </div>

    <script>
        (function () {
            const products = @json($productsPayload);
            const isEdit = @json($isEdit);
            const editProductId = @json($sale?->product_id);
            const editVariantId = @json($sale?->product_variant_id);
            const editQuantity = @json((int) ($sale?->quantity ?? 0));
            const initialVariantId = @json($selectedVariantId ? (int) $selectedVariantId : null);

            const productSelect = document.getElementById('product_id');
            const variantGroup = document.getElementById('variant_group');
            const variantSelect = document.getElementById('product_variant_id');
            const quantityInput = document.getElementById('quantity');
            const unitPriceInput = document.getElementById('unit_price');
            const stockHint = document.getElementById('stock_hint');
            const totalPreview = document.getElementById('total_preview');

            const byId = new Map(products.map(p => [String(p.id), p]));

            function updateTotal() {
                const qty = parseInt(quantityInput.value, 10) || 0;
                const price = parseFloat(unitPriceInput.value) || 0;
                totalPreview.textContent = (qty * price).toFixed(2);
            }

            function effectiveStock(product, variant) {
                let base = variant ? variant.stock : product.stock;
                if (isEdit && String(product.id) === String(editProductId)) {
                    if (!product.has_variants || (variant && String(variant.id) === String(editVariantId))) {
                        base += editQuantity;
                    }
                }
                return base;
            }

            function syncSelection(selectedVariantId = null) {
                const product = byId.get(String(productSelect.value));
                if (!product) {
                    variantGroup.style.display = 'none';
                    variantSelect.required = false;
                    variantSelect.innerHTML = '<option value="">Select variant...</option>';
                    stockHint.textContent = 'Select a product to view available stock.';
                    updateTotal();
                    return;
                }

                if (product.has_variants && product.variants.length > 0) {
                    variantGroup.style.display = '';
                    variantSelect.required = true;
                    const currentVal = selectedVariantId ? String(selectedVariantId) : '';
                    variantSelect.innerHTML = '<option value="">Select variant...</option>';
                    product.variants.forEach(v => {
                        const opt = document.createElement('option');
                        opt.value = String(v.id);
                        opt.textContent = `${v.label} (Stock: ${v.stock})`;
                        if (String(v.id) === String(currentVal)) {
                            opt.selected = true;
                        }
                        variantSelect.appendChild(opt);
                    });

                    const chosen = product.variants.find(v => String(v.id) === String(variantSelect.value));
                    if (chosen) {
                        const avail = effectiveStock(product, chosen);
                        stockHint.textContent = `Available stock for this variant: ${avail} unit(s).`;
                    } else {
                        stockHint.textContent = 'Select a variant to view available stock.';
                    }
                } else {
                    variantGroup.style.display = 'none';
                    variantSelect.required = false;
                    variantSelect.innerHTML = '<option value="">Select variant...</option>';
                    const avail = effectiveStock(product, null);
                    stockHint.textContent = `Available stock: ${avail} unit(s).`;
                }

                updateTotal();
            }

            jQuery(productSelect).select2({
                width: '100%',
                placeholder: 'Search products by name',
                minimumResultsForSearch: 0
            }).on('change', function () {
                const product = byId.get(String(productSelect.value));
                variantSelect.value = '';
                if (product && !product.has_variants) {
                    unitPriceInput.value = Number(product.price).toFixed(2);
                } else {
                    unitPriceInput.value = '';
                }
                syncSelection();
            });

            variantSelect.addEventListener('change', function () {
                const product = byId.get(String(productSelect.value));
                if (!product) return;
                const chosen = product.variants.find(v => String(v.id) === String(variantSelect.value));
                if (chosen) {
                    unitPriceInput.value = Number(chosen.price).toFixed(2);
                    const avail = effectiveStock(product, chosen);
                    stockHint.textContent = `Available stock for this variant: ${avail} unit(s).`;
                }
                updateTotal();
            });

            quantityInput.addEventListener('input', updateTotal);
            unitPriceInput.addEventListener('input', updateTotal);

            syncSelection(initialVariantId);
        })();
    </script>
</x-app-layout>
