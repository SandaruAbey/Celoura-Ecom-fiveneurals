{{-- Options such as size and grade, each combination with its own price and stock. Built by the script in products/form. --}}
@php
    $existingImages = ($product?->variants ?? collect())
        ->mapWithKeys(fn ($variant) => [$variant->option_key => $variant->imageUrl()]);
    $savedVariants = old('variants') !== null
        ? collect(old('variants'))->map(fn ($row, $key) => [
            'price' => $row['price'] ?? '',
            'discount_price' => $row['discount_price'] ?? '',
            'purchase_price' => $row['purchase_price'] ?? '',
            'stock' => $row['stock'] ?? '',
            'is_active' => filter_var($row['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'image_url' => $existingImages[$key] ?? null,
        ])
        : ($product?->variants ?? collect())->mapWithKeys(fn ($variant) => [$variant->option_key => [
            'price' => $variant->price,
            'discount_price' => $variant->discount_price,
            'purchase_price' => $variant->purchase_price,
            'stock' => $variant->stock,
            'is_active' => $variant->is_active,
            'image_url' => $variant->imageUrl(),
        ]]);
    $savedDefault = old('default_variant', $product?->variants?->firstWhere('is_default', true)?->option_key);
    $variantErrors = collect($errors->get('variants'))
        ->merge(collect($errors->get('variants.*'))->flatten())
        ->merge(collect($errors->get('variant_images.*'))->flatten())
        ->unique()
        ->values();
    $variantFormData = ['groups' => $optionGroups, 'saved' => $savedVariants, 'default' => $savedDefault];
@endphp

<div class="card adm-panel" id="variantPanel">
    <div class="adm-panel-head mb-1">
        <h2 class="adm-panel-title">Options</h2>
    </div>
    <p class="adm-panel-note mt-0 mb-3" id="variantIntro">Sell this product in sizes or grades, each with its own price and stock. Leave every option unticked for one price.</p>

    @if ($variantErrors->isNotEmpty())
        <div class="alert alert-danger py-2 mb-3" role="alert">
            <ul class="mb-0 ps-3">
                @foreach ($variantErrors as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <p class="adm-panel-note mb-0" id="variantNone" hidden></p>
    <div class="adm-variant-groups" id="variantGroups"></div>

    <div id="variantTableWrap" hidden>
        <div class="adm-variant-bulk" role="group" aria-label="Fill many rows at once">
            <label class="adm-variant-bulk-for">
                <span>Fill</span>
                <select class="form-select form-select-sm" id="variantBulkRows" aria-label="Rows to fill"></select>
            </label>
            <input class="form-control form-control-sm" type="number" id="variantBulkPrice" min="0.01" step="0.01" placeholder="Price" aria-label="Price for these rows">
            <input class="form-control form-control-sm" type="number" id="variantBulkSale" min="0.01" step="0.01" placeholder="Sale price" aria-label="Sale price for these rows">
            <input class="form-control form-control-sm" type="number" id="variantBulkCost" min="0" step="0.01" placeholder="Purchase price" aria-label="Purchase price for these rows">
            <input class="form-control form-control-sm" type="number" id="variantBulkStock" min="0" step="1" placeholder="Stock" aria-label="Stock for these rows">
            <button class="btn btn-sm btn-primary" type="button" id="variantBulkApply">Apply</button>
        </div>
        <p class="form-text mt-0 mb-2" id="variantBulkHelp" aria-live="polite">Empty boxes are left as they are.</p>

        <div class="table-responsive">
            <table class="table adm-table adm-variant-table mb-0">
                <thead>
                    <tr>
                        <th scope="col">Option</th>
                        <th scope="col">Image</th>
                        <th scope="col">Price{{ $currency ? ' ('.$currency.')' : '' }}</th>
                        <th scope="col">Sale price</th>
                        <th scope="col">Purchase price{{ $currency ? ' ('.$currency.')' : '' }}</th>
                        <th scope="col">Stock</th>
                        <th scope="col" class="text-center">Show</th>
                        <th scope="col" class="text-center">Shown first</th>
                    </tr>
                </thead>
                <tbody id="variantRows"></tbody>
            </table>
        </div>
        <p class="form-text mb-0 mt-2">Turn "Show" off to hide an option from customers. "Shown first" is the option the product page opens on. Without one, it opens on the first option in stock.</p>
    </div>
</div>

<script type="application/json" id="variantData">@json($variantFormData)</script>
