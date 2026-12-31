{{-- Add and edit use this form. $product is null when adding. --}}
@php
    $product = $product ?? null;
    $aiUrl = $product ? null : config('services.ai_chat.url');
    $currency = \App\Models\Currency::base()->code;
    $mainImage = ($product->image ?? null) ? asset('storage/products/'.$product->image) : null;
    $active = old('is_active', $product ? (int) $product->is_active : 1);
    $single = old('is_sell_as_a_single_item', $product ? (int) $product->is_sell_as_a_single_item : 0);
    $related = collect(old('related_products', $product?->relatedProducts->pluck('related_product_id')->all() ?? []))->map(fn ($id) => (int) $id)->all();
    $removing = collect(old('remove_images', []))->map(fn ($id) => (int) $id)->all();
    $dealValue = old('deal_ends_at', $product?->deal_ends_at?->format('Y-m-d\TH:i'));
@endphp

<form class="adm-form-grid" method="POST" enctype="multipart/form-data" novalidate id="adEditForm"
    data-ad-unsaved="{{ $errors->any() ? 'dirty' : '' }}" data-ad-save-label="{{ $product ? 'Save changes' : 'Add product' }}"
    action="{{ $product ? route('products.update', $product->id) : route('products.store') }}">
    @csrf

    <div class="adm-form-main">
        <div class="card adm-panel">
            <div class="mb-4">
                <label class="form-label" for="productName">Name <span class="starRequired" aria-hidden="true">*</span></label>
                <input class="form-control @error('name') is-invalid @enderror" type="text" id="productName" name="name" value="{{ old('name', $product->name ?? '') }}"
                    required maxlength="255" autocomplete="off" @error('name') aria-describedby="productNameError" aria-invalid="true" @enderror @unless ($product) autofocus @endunless>
                @error('name')
                    <div class="invalid-feedback" id="productNameError">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <div class="d-flex align-items-center justify-content-between">
                    <label class="form-label" for="productDescription">Description</label>
                    @if ($aiUrl)
                        <button class="btn btn-link btn-sm p-0" type="button" id="aiGenerate" hidden>
                            <i class="bx bx-bot me-1" aria-hidden="true"></i>Write with AI
                        </button>
                    @endif
                </div>
                <textarea class="form-control @error('description') is-invalid @enderror" id="productDescription" name="description" rows="7"
                    @error('description') aria-describedby="productDescriptionError" aria-invalid="true" @enderror>{{ old('description', $product->description ?? '') }}</textarea>
                @error('description')
                    <div class="invalid-feedback" id="productDescriptionError">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="card adm-panel">
            <h2 class="adm-panel-title mb-3">Price</h2>
            <p class="adm-panel-note mt-0 mb-3" id="variantPriceNote" hidden>Each option below has its own price. The store shows the lowest as "From".</p>
            <div class="row g-3">
                <div class="col-sm-6" data-simple-only>
                    <label class="form-label" for="productPrice">Price <span class="starRequired" aria-hidden="true">*</span></label>
                    <div class="input-group @error('price') has-validation @enderror">
                        @if ($currency)<span class="input-group-text">{{ $currency }}</span>@endif
                        <input class="form-control @error('price') is-invalid @enderror" type="number" id="productPrice" name="price" value="{{ old('price', $product->price ?? '') }}"
                            required min="0.01" step="0.01" inputmode="decimal" @error('price') aria-describedby="productPriceError" aria-invalid="true" @enderror>
                        @error('price')
                            <div class="invalid-feedback" id="productPriceError">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="col-sm-6" data-simple-only>
                    <label class="form-label" for="productSale">Sale price</label>
                    <div class="input-group @error('discount_price') has-validation @enderror">
                        @if ($currency)<span class="input-group-text">{{ $currency }}</span>@endif
                        <input class="form-control @error('discount_price') is-invalid @enderror" type="number" id="productSale" name="discount_price" value="{{ old('discount_price', $product->discount_price ?? '') }}"
                            min="0.01" step="0.01" inputmode="decimal" aria-describedby="productSaleHelp @error('discount_price') productSaleError @enderror" @error('discount_price') aria-invalid="true" @enderror>
                        @error('discount_price')
                            <div class="invalid-feedback" id="productSaleError">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="form-text" id="productSaleHelp" aria-live="polite">Leave empty when there is no sale.</div>
                </div>
                <div class="col-sm-6" data-simple-only>
                    <label class="form-label" for="productPurchasePrice">Purchase value (Cost)</label>
                    <div class="input-group @error('purchase_price') has-validation @enderror">
                        @if ($currency)<span class="input-group-text">{{ $currency }}</span>@endif
                        <input class="form-control @error('purchase_price') is-invalid @enderror" type="number" id="productPurchasePrice" name="purchase_price"
                            value="{{ old('purchase_price', $product && $product->purchase_price !== null ? $product->purchase_price : '') }}"
                            min="0" step="0.01" inputmode="decimal" placeholder="0.00"
                            aria-describedby="productPurchaseHelp @error('purchase_price') productPurchaseError @enderror" @error('purchase_price') aria-invalid="true" @enderror>
                        @error('purchase_price')
                            <div class="invalid-feedback" id="productPurchaseError">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="form-text d-flex flex-wrap align-items-center justify-content-between gap-2" id="productPurchaseHelp">
                        <span>Your buying / unit cost. Used for revenue &amp; profit analytics.</span>
                        <span id="productMarginBadge" class="badge bg-secondary" style="display: none;"></span>
                    </div>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="productDeal">Deal ends</label>
                    <input class="form-control @error('deal_ends_at') is-invalid @enderror" type="datetime-local" id="productDeal" name="deal_ends_at" value="{{ $dealValue }}"
                        aria-describedby="productDealHelp @error('deal_ends_at') productDealError @enderror" @error('deal_ends_at') aria-invalid="true" @enderror>
                    @error('deal_ends_at')
                        <div class="invalid-feedback" id="productDealError">{{ $message }}</div>
                    @enderror
                    <div class="form-text" id="productDealHelp">Shows this product in Deals until this time. Needs a sale price.</div>
                </div>
            </div>
        </div>

        @include('products.variants')

        <div class="card adm-panel">
            <h2 class="adm-panel-title mb-3">More photos</h2>

            @if ($product && $product->images->isNotEmpty())
                <ul class="adm-photos" aria-label="Current photos">
                    @foreach ($product->images as $photo)
                        <li>
                            <label class="adm-photo">
                                <img src="{{ asset('storage/products/sub-images/'.$photo->image_path) }}" alt="" loading="lazy">
                                <span class="adm-photo-remove">
                                    <input class="form-check-input" type="checkbox" name="remove_images[]" value="{{ $photo->id }}" @checked(in_array($photo->id, $removing))>
                                    Remove
                                </span>
                            </label>
                        </li>
                    @endforeach
                </ul>
            @endif

            <ul class="adm-photos" id="newPhotos" aria-label="Photos to add" hidden></ul>

            <label class="form-label" for="productPhotos">Add photos</label>
            <input class="form-control @error('sub_images') is-invalid @enderror @error('sub_images.*') is-invalid @enderror" type="file" id="productPhotos" name="sub_images[]" multiple
                accept="image/jpeg,image/png,image/webp,image/gif" data-max-mb="6" data-max-files="10" aria-describedby="productPhotosHelp">
            @error('sub_images')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
            @foreach ($errors->get('sub_images.*') as $messages)
                <div class="invalid-feedback d-block">{{ $messages[0] }}</div>
                @break
            @endforeach
            <div class="invalid-feedback" id="productPhotosProblem" hidden></div>
            <div class="form-text" id="productPhotosHelp">Up to 10 at a time. JPG, PNG or WebP, up to 6 MB each.</div>
        </div>

        <div class="card adm-panel">
            <label class="adm-panel-title d-block mb-1" for="productRelated">Related products</label>
            <p class="form-text mt-0 mb-2" id="productRelatedHelp">Shown on this product's page. If you choose none, the store shows others from the same category.</p>
            <select class="form-select" id="productRelated" name="related_products[]" multiple aria-describedby="productRelatedHelp">
                @foreach ($otherProducts as $other)
                    <option value="{{ $other->id }}" @selected(in_array($other->id, $related))>{{ $other->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="adm-form-side">
        <div class="card adm-panel">
            <x-admin-image-field id="productImage" name="image" label="Main photo" :current="$mainImage" remove-name="remove_image" remove-label="Remove this photo" :max-mb="6" />

            @if ($aiUrl)
                <div class="adm-ai-note mt-3" id="aiHint" hidden>
                    <i class="bx bx-bot" aria-hidden="true"></i>
                    <span>Add a photo and AI will suggest the details.</span>
                </div>
                <div class="adm-ai-note mt-3" id="aiLoading" role="status" hidden>
                    <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                    <span>Looking at the photo...</span>
                </div>
            @endif
        </div>

        @if ($aiUrl)
            <div class="card adm-panel" id="aiSuggestions" hidden>
                <div class="adm-panel-head">
                    <h2 class="adm-panel-title">AI suggestions</h2>
                    <button class="btn-close" type="button" id="aiDismiss" aria-label="Dismiss suggestions"></button>
                </div>
                <dl class="adm-ai-list" id="aiSuggestionList"></dl>
                <button class="btn btn-secondary w-100" type="button" id="aiApply">Use these details</button>
            </div>
        @endif

        <div class="card adm-panel">
            <div class="mb-4">
                <label class="form-label" for="productCategoryField">Category <span class="starRequired" aria-hidden="true">*</span></label>
                <select class="form-select @error('category_id') is-invalid @enderror" id="productCategoryField" name="category_id" required @error('category_id') aria-describedby="productCategoryError" aria-invalid="true" @enderror>
                    <option value="">Choose a category</option>
                    @foreach ($categories as $option)
                        <option value="{{ $option->id }}" @selected((string) old('category_id', $product->category_id ?? '') === (string) $option->id)>{{ $option->name }}@unless ($option->is_active) (hidden)@endunless</option>
                    @endforeach
                </select>
                @error('category_id')
                    <div class="invalid-feedback" id="productCategoryError">{{ $message }}</div>
                @enderror
            </div>

            <p class="adm-panel-note mb-0" id="variantStockNote" hidden>Stock is set for each option under Options.</p>
            <div data-simple-only>
                <label class="form-label" for="productQuantity">Stock <span class="starRequired" aria-hidden="true">*</span></label>
                <input class="form-control @error('available_qty') is-invalid @enderror" type="number" id="productQuantity" name="available_qty" value="{{ old('available_qty', $product ? (int) $product->available_qty : '') }}"
                    required min="0" step="1" inputmode="numeric" aria-describedby="productQuantityHelp @error('available_qty') productQuantityError @enderror" @error('available_qty') aria-invalid="true" @enderror>
                @error('available_qty')
                    <div class="invalid-feedback" id="productQuantityError">{{ $message }}</div>
                @enderror
                <div class="form-text" id="productQuantityHelp">At 0, the store shows this product as out of stock.</div>
            </div>
        </div>

        <div class="card adm-panel">
            <input type="hidden" name="is_active" value="0">
            <div class="form-check form-switch mb-1">
                <input class="form-check-input" type="checkbox" role="switch" id="productActive" name="is_active" value="1" aria-describedby="productActiveHelp" @checked($active)>
                <label class="form-check-label" for="productActive">Show on the store</label>
            </div>
            <div class="form-text mb-3" id="productActiveHelp">When off, customers cannot find or open this product.</div>

            <input type="hidden" name="is_sell_as_a_single_item" value="0">
            <div class="form-check form-switch mb-1">
                <input class="form-check-input" type="checkbox" role="switch" id="productSingle" name="is_sell_as_a_single_item" value="1" aria-describedby="productSingleHelp" @checked($single)>
                <label class="form-check-label" for="productSingle">Limit to one per customer order</label>
            </div>
            <div class="form-text mb-0" id="productSingleHelp">Customers cannot add more than one to their cart.</div>
        </div>
    </div>

    <div class="adm-form-actions">
        <a class="btn btn-secondary" href="{{ route('products') }}">Cancel</a>
        <button class="btn btn-primary" type="submit">{{ $product ? 'Save changes' : 'Add product' }}</button>
    </div>
</form>

@push('scripts')
    <script src="{{ asset('assets/js/admin-forms.js') }}?v={{ filemtime(public_path('assets/js/admin-forms.js')) }}"></script>
    <script>
        (function () {
            $('#productRelated').select2({ width: '100%', placeholder: 'Search for products' });

            // How much the sale takes off
            const price = document.getElementById('productPrice');
            const sale = document.getElementById('productSale');
            const help = document.getElementById('productSaleHelp');
            const emptyHelp = help.textContent;
            const serverError = document.getElementById('productSaleError');
            const showSaving = (event) => {
                if (serverError && !event) return;
                if (serverError) {
                    serverError.remove();
                    sale.classList.remove('is-invalid');
                }
                const full = parseFloat(price.value);
                const reduced = parseFloat(sale.value);
                help.textContent = full > 0 && reduced > 0
                    ? (reduced < full ? `${Math.round((full - reduced) / full * 100)}% off the price.` : 'The sale price must be lower than the price.')
                    : emptyHelp;
            };
            price.addEventListener('input', showSaving);
            sale.addEventListener('input', showSaving);
            showSaving();

            // Options: tick sizes or grades, and each combination gets a row with its own price and stock
            (() => {
                const data = JSON.parse(document.getElementById('variantData').textContent);
                const category = document.getElementById('productCategoryField');
                const groupsBox = document.getElementById('variantGroups');
                const none = document.getElementById('variantNone');
                const wrap = document.getElementById('variantTableWrap');
                const rows = document.getElementById('variantRows');
                const bulkRows = document.getElementById('variantBulkRows');
                const bulkHelp = document.getElementById('variantBulkHelp');
                const simpleOnly = document.querySelectorAll('[data-simple-only]');
                const notes = [document.getElementById('variantPriceNote'), document.getElementById('variantStockNote')];

                // Typed values are kept by combination, so unticking and ticking an option again loses nothing.
                const values = {};
                const chosen = new Set();
                let shownFirst = data.default || '';
                Object.entries(data.saved || {}).forEach(([key, row]) => {
                    values[key] = {
                        price: row.price ?? '',
                        discount_price: row.discount_price ?? '',
                        purchase_price: row.purchase_price ?? '',
                        stock: row.stock ?? '',
                        is_active: row.is_active === undefined ? true : [true, 1, '1', 'true'].includes(row.is_active),
                        image_url: row.image_url ?? null,
                    };
                    key.split('-').forEach((id) => chosen.add(Number(id)));
                });

                const keyFor = (ids) => [...ids].sort((a, b) => a - b).join('-');
                const groups = () => data.groups[category.value] || [];
                const usedGroups = () => groups()
                    .map((group) => ({ ...group, options: group.options.filter((option) => chosen.has(option.id)) }))
                    .filter((group) => group.options.length);
                const combinations = () => usedGroups().reduce(
                    (list, group) => list.flatMap((combo) => group.options.map((option) => [...combo, option])),
                    [[]]
                ).filter((combo) => combo.length);

                const cell = (key, field, attrs) => {
                    const input = document.createElement('input');
                    input.className = 'form-control form-control-sm';
                    input.type = 'number';
                    input.name = `variants[${key}][${field}]`;
                    input.value = values[key][field] ?? '';
                    Object.entries(attrs).forEach(([name, value]) => input.setAttribute(name, value));
                    input.addEventListener('input', () => { values[key][field] = input.value; });
                    const td = document.createElement('td');
                    td.append(input);
                    return td;
                };

                const pendingFiles = {};
                const pendingPreviews = {};
                const removedImages = {};

                const makeColorDot = (colorCode) => {
                    const dot = document.createElement('span');
                    dot.className = 'adm-color-dot';
                    dot.style.background = colorCode;
                    dot.setAttribute('aria-hidden', 'true');
                    return dot;
                };

                const imageCell = (key, label) => {
                    const td = document.createElement('td');
                    td.className = 'adm-variant-img-cell';

                    const box = document.createElement('div');
                    box.className = 'adm-variant-img-wrap';

                    const thumb = document.createElement('span');
                    thumb.className = 'adm-variant-thumb';

                    const removeInput = Object.assign(document.createElement('input'), {
                        type: 'hidden',
                        name: `remove_variant_images[${key}]`,
                        value: removedImages[key] ? '1' : '0',
                    });

                    const fileInput = Object.assign(document.createElement('input'), {
                        type: 'file',
                        name: `variant_images[${key}]`,
                        accept: 'image/jpeg,image/png,image/webp,image/gif',
                        className: 'visually-hidden',
                    });
                    fileInput.setAttribute('aria-label', `Image for ${label}`);

                    if (pendingFiles[key] && typeof DataTransfer !== 'undefined') {
                        const dt = new DataTransfer();
                        dt.items.add(pendingFiles[key]);
                        fileInput.files = dt.files;
                    }

                    const uploadLabel = document.createElement('label');
                    uploadLabel.className = 'btn btn-sm btn-primary adm-variant-img-btn';
                    const uploadText = document.createElement('span');
                    uploadLabel.append(uploadText, fileInput);

                    const clearBtn = document.createElement('button');
                    clearBtn.type = 'button';
                    clearBtn.className = 'btn btn-sm btn-link text-danger p-0 px-1 adm-variant-img-clear';
                    clearBtn.innerHTML = '&times;';
                    clearBtn.title = `Remove image for ${label}`;
                    clearBtn.setAttribute('aria-label', `Remove image for ${label}`);

                    const syncPreview = () => {
                        const src = pendingPreviews[key] || (!removedImages[key] ? values[key]?.image_url : null);
                        if (src) {
                            const img = document.createElement('img');
                            img.src = src;
                            img.alt = label;
                            thumb.replaceChildren(img);
                            uploadText.textContent = 'Change';
                            clearBtn.hidden = false;
                        } else {
                            thumb.innerHTML = '<i class="bx bx-image-add" aria-hidden="true"></i>';
                            uploadText.textContent = 'Upload';
                            clearBtn.hidden = true;
                        }
                    };

                    fileInput.addEventListener('change', () => {
                        const file = fileInput.files?.[0];
                        if (!file) return;
                        if (pendingPreviews[key]) URL.revokeObjectURL(pendingPreviews[key]);
                        pendingFiles[key] = file;
                        pendingPreviews[key] = URL.createObjectURL(file);
                        removedImages[key] = false;
                        removeInput.value = '0';
                        syncPreview();
                    });

                    clearBtn.addEventListener('click', () => {
                        if (pendingPreviews[key]) URL.revokeObjectURL(pendingPreviews[key]);
                        delete pendingFiles[key];
                        delete pendingPreviews[key];
                        fileInput.value = '';
                        removedImages[key] = true;
                        removeInput.value = '1';
                        syncPreview();
                        fileInput.dispatchEvent(new Event('change', { bubbles: true }));
                    });

                    syncPreview();
                    box.append(thumb, uploadLabel, clearBtn, removeInput);
                    td.append(box);
                    return td;
                };

                const drawRows = () => {
                    const combos = combinations();
                    // A product just being split into options starts each row at its single price & cost. Later rows start empty.
                    const simplePrice = Object.keys(values).length ? '' : document.getElementById('productPrice').value;
                    const simpleCost = Object.keys(values).length ? '' : (document.getElementById('productPurchasePrice')?.value ?? '');
                    rows.replaceChildren(...combos.map((combo) => {
                        const key = keyFor(combo.map((option) => option.id));
                        const label = combo.map((option) => option.name).join(' · ');
                        values[key] ??= { price: simplePrice, discount_price: '', purchase_price: simpleCost, stock: '', is_active: true, image_url: null };

                        const tr = document.createElement('tr');
                        tr.dataset.options = combo.map((option) => option.id).join(',');
                        const name = document.createElement('th');
                        name.scope = 'row';
                        name.className = 'adm-variant-name';
                        combo.forEach((option, idx) => {
                            if (idx > 0) name.append(document.createTextNode(' · '));
                            if (option.color_code) name.append(makeColorDot(option.color_code));
                            name.append(document.createTextNode(option.name));
                        });
                        tr.append(name);
                        tr.append(imageCell(key, label));
                        tr.append(cell(key, 'price', { min: '0.01', step: '0.01', required: '', inputmode: 'decimal', 'aria-label': `Price for ${label}` }));
                        tr.append(cell(key, 'discount_price', { min: '0.01', step: '0.01', inputmode: 'decimal', placeholder: 'None', 'aria-label': `Sale price for ${label}` }));
                        tr.append(cell(key, 'purchase_price', { min: '0', step: '0.01', inputmode: 'decimal', placeholder: '0.00', 'aria-label': `Purchase price for ${label}` }));
                        tr.append(cell(key, 'stock', { min: '0', step: '1', required: '', inputmode: 'numeric', 'aria-label': `Stock for ${label}` }));

                        const show = document.createElement('td');
                        show.className = 'text-center';
                        const off = Object.assign(document.createElement('input'), { type: 'hidden', name: `variants[${key}][is_active]`, value: '0' });
                        const switchBox = Object.assign(document.createElement('div'), { className: 'form-check form-switch d-inline-block m-0' });
                        const toggle = Object.assign(document.createElement('input'), { className: 'form-check-input', type: 'checkbox', name: `variants[${key}][is_active]`, value: '1' });
                        toggle.setAttribute('role', 'switch');
                        toggle.setAttribute('aria-label', `Show ${label}`);
                        switchBox.append(toggle);
                        show.append(off, switchBox);
                        toggle.checked = values[key].is_active;
                        toggle.addEventListener('change', () => { values[key].is_active = toggle.checked; });
                        tr.append(show);

                        const first = document.createElement('td');
                        first.className = 'text-center';
                        const radio = Object.assign(document.createElement('input'), { className: 'form-check-input', type: 'radio', name: 'default_variant', value: key });
                        radio.setAttribute('aria-label', `Open the product page on ${label}`);
                        first.append(radio);
                        radio.checked = shownFirst === key;
                        radio.addEventListener('change', () => { shownFirst = key; });
                        tr.append(first);
                        return tr;
                    }));

                    // The rows Fill can apply to: all of them, or those with one option, such as every "Alba".
                    const previous = bulkRows.value;
                    bulkRows.replaceChildren(new Option('All rows', ''), ...usedGroups().flatMap((group) =>
                        group.options.map((option) => new Option(`${group.name}: ${option.name}`, option.id))));
                    bulkRows.value = [...bulkRows.options].some((option) => option.value === previous) ? previous : '';

                    const hasRows = combos.length > 0;
                    wrap.hidden = !hasRows;
                    simpleOnly.forEach((element) => { element.hidden = hasRows; });
                    notes.forEach((note) => { note.hidden = !hasRows; });
                };

                const drawGroups = () => {
                    const list = groups();
                    none.hidden = list.length > 0;
                    none.textContent = category.value
                        ? 'This category has no options yet. Add sizes or grades in Variation Management and link them to this category.'
                        : 'Choose a category to see its options.';
                    groupsBox.replaceChildren(...list.map((group) => {
                        const fieldset = document.createElement('fieldset');
                        fieldset.className = 'adm-variant-group';
                        const legend = document.createElement('legend');
                        legend.textContent = group.name;
                        const chips = document.createElement('div');
                        chips.className = 'adm-variant-chips';
                        group.options.forEach((option) => {
                            const label = document.createElement('label');
                            label.className = 'adm-variant-chip';
                            const box = document.createElement('input');
                            box.type = 'checkbox';
                            box.checked = chosen.has(option.id);
                            box.addEventListener('change', () => {
                                box.checked ? chosen.add(option.id) : chosen.delete(option.id);
                                drawRows();
                            });
                            if (option.color_code) {
                                label.append(box, makeColorDot(option.color_code), document.createTextNode(option.name));
                            } else {
                                label.append(box, document.createTextNode(option.name));
                            }
                            chips.append(label);
                        });
                        fieldset.append(legend, chips);
                        return fieldset;
                    }));
                    drawRows();
                };

                document.getElementById('variantBulkApply').addEventListener('click', () => {
                    const fill = {
                        price: document.getElementById('variantBulkPrice').value,
                        discount_price: document.getElementById('variantBulkSale').value,
                        purchase_price: document.getElementById('variantBulkCost').value,
                        stock: document.getElementById('variantBulkStock').value,
                    };
                    const only = bulkRows.value;
                    let count = 0;
                    rows.querySelectorAll('tr').forEach((tr) => {
                        if (only && !tr.dataset.options.split(',').includes(only)) return;
                        count++;
                        Object.entries(fill).forEach(([field, value]) => {
                            if (value === '') return;
                            const input = tr.querySelector(`input[name$="[${field}]"]`);
                            input.value = value;
                            input.dispatchEvent(new Event('input'));
                        });
                    });
                    bulkHelp.textContent = Object.values(fill).some((value) => value !== '')
                        ? `Filled ${count} ${count === 1 ? 'row' : 'rows'}.`
                        : 'Type a price, sale price or stock first.';
                });

                category.addEventListener('change', drawGroups);
                drawGroups();
            })();

            // Previews and limits for the extra photos
            const photos = document.getElementById('productPhotos');
            const list = document.getElementById('newPhotos');
            const problem = document.getElementById('productPhotosProblem');
            photos.addEventListener('change', () => {
                const files = [...photos.files];
                const limit = Number(photos.dataset.maxMb) * 1024 * 1024;
                const message = files.length > Number(photos.dataset.maxFiles)
                    ? 'Add up to 10 photos at a time.'
                    : (files.some((file) => file.size > limit) ? 'One of these photos is too large. The limit is 6 MB each.' : '');

                problem.textContent = message;
                problem.hidden = !message;
                problem.classList.toggle('d-block', !!message);
                photos.classList.toggle('is-invalid', !!message);
                if (message) photos.value = '';

                list.replaceChildren(...(message ? [] : files).map((file) => {
                    const item = document.createElement('li');
                    const image = document.createElement('img');
                    image.className = 'adm-photo-new';
                    image.alt = '';
                    image.src = URL.createObjectURL(file);
                    item.append(image);
                    return item;
                }));
                list.hidden = list.children.length === 0;
            });

            // Live estimated profit & margin preview
            const priceEl = document.getElementById('productPrice');
            const saleEl = document.getElementById('productSale');
            const costEl = document.getElementById('productPurchasePrice');
            const marginBadge = document.getElementById('productMarginBadge');

            function updateMargin() {
                if (!marginBadge || !costEl || !priceEl) return;
                const sale = parseFloat(saleEl?.value || '');
                const price = parseFloat(priceEl.value || '');
                const effectiveSell = !isNaN(sale) && sale > 0 ? sale : price;
                const cost = parseFloat(costEl.value || '');

                if (isNaN(effectiveSell) || effectiveSell <= 0 || isNaN(cost) || costEl.value === '') {
                    marginBadge.style.display = 'none';
                    return;
                }

                const profit = effectiveSell - cost;
                const margin = (profit / effectiveSell) * 100;
                const sign = profit >= 0 ? '+' : '';
                marginBadge.textContent = `Profit: ${sign}${profit.toFixed(2)} (${margin.toFixed(1)}%)`;
                marginBadge.className = 'badge ' + (profit > 0 ? 'bg-success' : (profit < 0 ? 'bg-danger' : 'bg-secondary'));
                marginBadge.style.display = 'inline-flex';
            }

            [priceEl, saleEl, costEl].forEach((el) => {
                if (el) el.addEventListener('input', updateMargin);
            });
            updateMargin();
        })();
    </script>

    @if ($aiUrl)
        @include('products.ai-script', ['aiUrl' => $aiUrl])
    @endif
@endpush
