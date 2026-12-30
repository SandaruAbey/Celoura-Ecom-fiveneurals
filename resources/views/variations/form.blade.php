{{-- Add and edit use this form. $variation is null when adding. --}}
@php
    $variation = $variation ?? null;
    $optionUse = $optionUse ?? collect();
    $products = $products ?? collect();
    $active = old('is_active', $variation ? (int) $variation->is_active : 1);

    // Rows in the order shown. After a mistake, the rows as they were sent.
    $optionRows = collect(old('options', $variation
        ? $variation->options->map(fn ($option) => [
            'id' => $option->id,
            'name' => $option->name,
            'color_code' => $option->color_code,
        ])->all()
        : [['id' => null, 'name' => '', 'color_code' => '']]))
        ->map(fn ($row) => [
            'id' => $row['id'] ?? null,
            'name' => $row['name'] ?? '',
            'color_code' => $row['color_code'] ?? '',
            'products' => (int) ($optionUse[$row['id'] ?? 0] ?? 0),
        ])
        ->values();

    $chosenCategories = collect(old('categories', $variation?->categories->pluck('id')->all() ?? []))->map(fn ($id) => (int) $id);
    // Categories whose products are sold in these options cannot be unlinked.
    $lockedCategories = $products->pluck('category_id')->unique();
    $optionErrors = collect($errors->get('options'))->merge(collect($errors->get('options.*'))->flatten())->unique()->values();
@endphp

<form class="adm-form-grid" method="POST" novalidate id="adEditForm"
    data-ad-unsaved="{{ $errors->any() ? 'dirty' : '' }}" data-ad-save-label="{{ $variation ? 'Save changes' : 'Add variation' }}"
    action="{{ $variation ? route('variations.update', $variation->id) : route('variations.store') }}">
    @csrf

    <div class="adm-form-main adm-form-side">
        <div class="card adm-panel">
            <div class="mb-4">
                <label class="form-label" for="variationName">Name <span class="starRequired" aria-hidden="true">*</span></label>
                <input class="form-control @error('name') is-invalid @enderror" type="text" id="variationName" name="name" value="{{ old('name', $variation->name ?? '') }}"
                    required maxlength="100" autocomplete="off" placeholder="Size, Grade"
                    aria-describedby="variationNameHelp @error('name') variationNameError @enderror" @error('name') aria-invalid="true" @enderror @unless ($variation) autofocus @endunless>
                @error('name')
                    <div class="invalid-feedback" id="variationNameError">{{ $message }}</div>
                @enderror
                <div class="form-text" id="variationNameHelp">Customers see this above the choices on the product page.</div>
            </div>

            <div>
                <label class="form-label" for="variationDescription">Note for staff</label>
                <textarea class="form-control @error('description') is-invalid @enderror" id="variationDescription" name="description" rows="3" maxlength="1000"
                    aria-describedby="variationDescriptionHelp @error('description') variationDescriptionError @enderror" @error('description') aria-invalid="true" @enderror>{{ old('description', $variation->description ?? '') }}</textarea>
                @error('description')
                    <div class="invalid-feedback" id="variationDescriptionError">{{ $message }}</div>
                @enderror
                <div class="form-text" id="variationDescriptionHelp">Optional. Not shown to customers.</div>
            </div>
        </div>

        <div class="card adm-panel">
            <div class="adm-panel-head mb-1">
                <h2 class="adm-panel-title" id="optionsTitle">Options</h2>
            </div>
            <p class="adm-panel-note mt-0 mb-3">Customers see them in this order. Optionally pick a color swatch for each option (great for Colours). Renaming one keeps it on every product that uses it.</p>

            @if ($optionErrors->isNotEmpty())
                <div class="alert alert-danger py-2 mb-3" role="alert" id="optionsError">
                    <ul class="mb-0 ps-3">
                        @foreach ($optionErrors as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <ol class="adm-option-list" id="optionList" aria-labelledby="optionsTitle">
                @foreach ($optionRows as $row)
                    <li class="adm-option-row" data-products="{{ $row['products'] }}">
                        <input type="hidden" data-field="id" value="{{ $row['id'] }}">
                        <input type="hidden" data-field="color_code" value="{{ $row['color_code'] }}">
                        <span class="adm-option-num" aria-hidden="true"></span>
                        <span class="adm-option-color {{ $row['color_code'] ? 'has-color' : '' }}">
                            <label class="adm-option-swatch" title="{{ $row['color_code'] ? 'Color: ' . $row['color_code'] . ' (click to change)' : 'Add color swatch (optional)' }}"
                                @if ($row['color_code']) style="background: {{ $row['color_code'] }};" @endif>
                                <input type="color" data-color-picker value="{{ $row['color_code'] ?: '#F82BA9' }}" aria-label="Pick color">
                                <span class="adm-option-swatch-plus" aria-hidden="true"><i class="bx bx-palette"></i></span>
                            </label>
                            <button type="button" class="adm-option-color-clear" data-color-clear title="Remove color" aria-label="Remove color" @unless ($row['color_code']) hidden @endunless>&times;</button>
                        </span>
                        <input class="form-control" type="text" data-field="name" value="{{ $row['name'] }}" maxlength="60" autocomplete="off" placeholder="Pink, Blue, 100g">
                        @if ($row['products'] > 0)
                            <span class="adm-option-use" title="Sold in {{ $row['products'] }} {{ Str::plural('product', $row['products']) }}">{{ $row['products'] }} {{ Str::plural('product', $row['products']) }}</span>
                        @endif
                        <span class="adm-option-tools">
                            <button class="btn btn-icon btn-secondary" type="button" data-move="-1"><i class="bx bx-chevron-up" aria-hidden="true"></i></button>
                            <button class="btn btn-icon btn-secondary" type="button" data-move="1"><i class="bx bx-chevron-down" aria-hidden="true"></i></button>
                            <button class="btn btn-icon btn-danger" type="button" data-remove><i class="bx bx-trash" aria-hidden="true"></i></button>
                        </span>
                    </li>
                @endforeach
            </ol>

            <template id="optionTemplate">
                <li class="adm-option-row" data-products="0">
                    <input type="hidden" data-field="id" value="">
                    <input type="hidden" data-field="color_code" value="">
                    <span class="adm-option-num" aria-hidden="true"></span>
                    <span class="adm-option-color">
                        <label class="adm-option-swatch" title="Add color swatch (optional)">
                            <input type="color" data-color-picker value="#F82BA9" aria-label="Pick color">
                            <span class="adm-option-swatch-plus" aria-hidden="true"><i class="bx bx-palette"></i></span>
                        </label>
                        <button type="button" class="adm-option-color-clear" data-color-clear title="Remove color" aria-label="Remove color" hidden>&times;</button>
                    </span>
                    <input class="form-control" type="text" data-field="name" value="" maxlength="60" autocomplete="off" placeholder="Pink, Blue, 250g">
                    <span class="adm-option-tools">
                        <button class="btn btn-icon btn-secondary" type="button" data-move="-1"><i class="bx bx-chevron-up" aria-hidden="true"></i></button>
                        <button class="btn btn-icon btn-secondary" type="button" data-move="1"><i class="bx bx-chevron-down" aria-hidden="true"></i></button>
                        <button class="btn btn-icon btn-danger" type="button" data-remove><i class="bx bx-trash" aria-hidden="true"></i></button>
                    </span>
                </li>
            </template>

            <button class="btn btn-secondary btn-sm mt-3" type="button" id="addOption"><i class="bx bx-plus me-1" aria-hidden="true"></i>Add option</button>
            <p class="visually-hidden" id="optionStatus" aria-live="polite"></p>
        </div>
    </div>

    <div class="adm-form-side">
        <div class="card adm-panel">
            <fieldset>
                <legend class="form-label mb-1">Categories</legend>
                <p class="form-text mt-0 mb-3">Products in these categories can be sold in these options.</p>
                @error('categories')
                    <div class="alert alert-danger py-2 mb-3" role="alert">{{ $message }}</div>
                @enderror
                @if ($categories->isEmpty())
                    <p class="adm-panel-note mb-0">No categories yet.</p>
                @else
                    <div class="adm-variant-chips">
                        @foreach ($categories as $category)
                            @php $locked = $lockedCategories->contains($category->id); @endphp
                            <label class="adm-variant-chip {{ $locked ? 'is-locked' : '' }}" @if ($locked) title="Products here are sold in these options" @endif>
                                @if ($locked)
                                    <input type="hidden" name="categories[]" value="{{ $category->id }}">
                                    <input type="checkbox" checked disabled>
                                @else
                                    <input type="checkbox" name="categories[]" value="{{ $category->id }}" @checked($chosenCategories->contains($category->id))>
                                @endif
                                {{ $category->name }}
                                @unless ($category->is_active)
                                    <span class="adm-variant-chip-note">hidden</span>
                                @endunless
                            </label>
                        @endforeach
                    </div>
                    @if ($lockedCategories->isNotEmpty())
                        <p class="form-text mt-3 mb-0">Greyed categories have products sold in these options, so they stay linked.</p>
                    @endif
                @endif
            </fieldset>
        </div>

        <div class="card adm-panel">
            <input type="hidden" name="is_active" value="0">
            <div class="form-check form-switch mb-1">
                <input class="form-check-input" type="checkbox" role="switch" id="variationActive" name="is_active" value="1" aria-describedby="variationActiveHelp" @checked($active)>
                <label class="form-check-label" for="variationActive">Offer on the product form</label>
            </div>
            <div class="form-text mb-0" id="variationActiveHelp">When off, new products cannot choose these options. Products already sold in them keep them.</div>
        </div>

        @if ($variation)
            <div class="card adm-panel">
                <h2 class="adm-panel-title mb-2">Used by</h2>
                @if ($products->isEmpty())
                    <p class="adm-panel-note mb-0">No products are sold in these options yet.</p>
                @else
                    <ul class="adm-used-list">
                        @foreach ($products->take(8) as $product)
                            <li>
                                @can('update_product_management')
                                    <a href="{{ route('products.edit', $product->id) }}">{{ $product->name }}</a>
                                @else
                                    {{ $product->name }}
                                @endcan
                            </li>
                        @endforeach
                    </ul>
                    @if ($products->count() > 8)
                        <p class="adm-panel-note mt-2 mb-0">and {{ $products->count() - 8 }} more.</p>
                    @endif
                @endif
            </div>
        @endif
    </div>

    <div class="adm-form-actions">
        <a class="btn btn-secondary" href="{{ route('variations') }}">Cancel</a>
        <button class="btn btn-primary" type="submit">{{ $variation ? 'Save changes' : 'Add variation' }}</button>
    </div>
</form>

@push('scripts')
    <script src="{{ asset('assets/js/admin-forms.js') }}?v={{ filemtime(public_path('assets/js/admin-forms.js')) }}"></script>
    <script>
        (function () {
            const list = document.getElementById('optionList');
            const template = document.getElementById('optionTemplate');
            const status = document.getElementById('optionStatus');
            const nameOf = (row) => row.querySelector('[data-field="name"]').value.trim() || 'New option';

            // Names and labels follow the order on screen, which is the order saved.
            const renumber = () => {
                const rows = [...list.children];
                rows.forEach((row, index) => {
                    const label = nameOf(row);
                    const used = Number(row.dataset.products);
                    row.querySelector('.adm-option-num').textContent = index + 1;
                    row.querySelector('[data-field="id"]').name = `options[${index}][id]`;
                    row.querySelector('[data-field="color_code"]').name = `options[${index}][color_code]`;
                    const name = row.querySelector('[data-field="name"]');
                    name.name = `options[${index}][name]`;
                    name.setAttribute('aria-label', `Option ${index + 1} name`);

                    const up = row.querySelector('[data-move="-1"]');
                    const down = row.querySelector('[data-move="1"]');
                    const remove = row.querySelector('[data-remove]');
                    up.disabled = index === 0;
                    down.disabled = index === rows.length - 1;
                    up.setAttribute('aria-label', `Move ${label} up`);
                    down.setAttribute('aria-label', `Move ${label} down`);
                    // An option a product is sold in stays. The server refuses too.
                    remove.disabled = used > 0 || rows.length === 1;
                    remove.setAttribute('aria-label', `Remove ${label}`);
                    remove.title = used > 0 ? `Sold in ${used} ${used === 1 ? 'product' : 'products'}. Untick it on those products first.` : 'Remove';
                });
            };

            document.getElementById('addOption').addEventListener('click', () => {
                const row = template.content.firstElementChild.cloneNode(true);
                list.append(row);
                renumber();
                row.querySelector('[data-field="name"]').focus();
            });

            list.addEventListener('click', (event) => {
                const button = event.target.closest('button');
                if (!button || button.disabled) return;
                const row = button.closest('.adm-option-row');

                if (button.hasAttribute('data-color-clear')) {
                    const wrap = row.querySelector('.adm-option-color');
                    const hidden = row.querySelector('[data-field="color_code"]');
                    const swatch = row.querySelector('.adm-option-swatch');
                    hidden.value = '';
                    wrap.classList.remove('has-color');
                    swatch.style.background = '';
                    swatch.title = 'Add color swatch (optional)';
                    button.hidden = true;
                    list.dispatchEvent(new Event('change', { bubbles: true }));
                    return;
                }

                if (button.hasAttribute('data-remove')) {
                    const next = row.nextElementSibling || row.previousElementSibling;
                    status.textContent = `${nameOf(row)} removed.`;
                    row.remove();
                    renumber();
                    next?.querySelector('[data-field="name"]').focus();
                    return;
                }

                const step = Number(button.dataset.move);
                const target = step < 0 ? row.previousElementSibling : row.nextElementSibling;
                if (!target) return;
                step < 0 ? target.before(row) : target.after(row);
                renumber();
                status.textContent = `${nameOf(row)} moved to position ${[...list.children].indexOf(row) + 1}.`;
                // Keep focus on the same button, or its partner if it is now at the end.
                (button.disabled ? row.querySelector(`[data-move="${-step}"]`) : button).focus();
                list.dispatchEvent(new Event('change', { bubbles: true }));
            });

            // Enter in an option adds the next one, as people expect from a list.
            list.addEventListener('keydown', (event) => {
                if (event.key !== 'Enter' || !event.target.matches('[data-field="name"]')) return;
                event.preventDefault();
                const row = event.target.closest('.adm-option-row');
                if (row === list.lastElementChild) {
                    document.getElementById('addOption').click();
                } else {
                    row.nextElementSibling.querySelector('[data-field="name"]').focus();
                }
            });

            list.addEventListener('input', (event) => {
                if (event.target.matches('[data-color-picker]')) {
                    const row = event.target.closest('.adm-option-row');
                    const color = event.target.value.toUpperCase();
                    const wrap = row.querySelector('.adm-option-color');
                    const hidden = row.querySelector('[data-field="color_code"]');
                    const swatch = row.querySelector('.adm-option-swatch');
                    const clearBtn = row.querySelector('[data-color-clear]');
                    hidden.value = color;
                    wrap.classList.add('has-color');
                    swatch.style.background = color;
                    swatch.title = `Color: ${color} (click to change)`;
                    clearBtn.hidden = false;
                    return;
                }
                renumber();
            });
            renumber();
        })();
    </script>
@endpush
