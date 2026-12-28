{{-- Add and edit use this form. $collection is null when adding. --}}
@php
    $collection = $collection ?? null;
    $active = old('is_active', $collection ? (int) $collection->is_active : 1);
    $chosen = collect(old('products', $collection?->products->pluck('id')->all() ?? []))->map(fn ($id) => (int) $id)->values();
    $productErrors = collect($errors->get('products'))->merge(collect($errors->get('products.*'))->flatten())->unique()->values();
@endphp

<form class="adm-form-grid" method="POST" novalidate id="adEditForm"
    data-ad-unsaved="{{ $errors->any() ? 'dirty' : '' }}" data-ad-save-label="{{ $collection ? 'Save changes' : 'Add collection' }}"
    action="{{ $collection ? route('collections.update', $collection->id) : route('collections.store') }}">
    @csrf
    @if ($collection)
        @method('PUT')
    @endif

    <div class="adm-form-main adm-form-side">
        <div class="card adm-panel">
            <div class="mb-4">
                <label class="form-label" for="collectionName">Name <span class="starRequired" aria-hidden="true">*</span></label>
                <input class="form-control @error('name') is-invalid @enderror" type="text" id="collectionName" name="name" value="{{ old('name', $collection->name ?? '') }}"
                    required maxlength="80" autocomplete="off" placeholder="Gift ideas"
                    aria-describedby="collectionNameHelp @error('name') collectionNameError @enderror" @error('name') aria-invalid="true" @enderror @unless ($collection) autofocus @endunless>
                @error('name')
                    <div class="invalid-feedback" id="collectionNameError">{{ $message }}</div>
                @enderror
                <div class="form-text" id="collectionNameHelp">The heading customers see above these products on the home page.</div>
            </div>

            <div>
                <label class="form-label" for="collectionDescription">Note for staff</label>
                <textarea class="form-control @error('description') is-invalid @enderror" id="collectionDescription" name="description" rows="3" maxlength="1000"
                    aria-describedby="collectionDescriptionHelp @error('description') collectionDescriptionError @enderror" @error('description') aria-invalid="true" @enderror>{{ old('description', $collection->description ?? '') }}</textarea>
                @error('description')
                    <div class="invalid-feedback" id="collectionDescriptionError">{{ $message }}</div>
                @enderror
                <div class="form-text" id="collectionDescriptionHelp">Optional. Not shown to customers.</div>
            </div>
        </div>

        <div class="card adm-panel">
            <div class="adm-panel-head mb-1">
                <h2 class="adm-panel-title" id="pickedTitle">Products <span class="adm-count" id="pickedCount"></span></h2>
            </div>
            <p class="adm-panel-note mt-0 mb-3">Shown in this order. The home page shows the first {{ \App\Models\ProductList::HOME_PRODUCTS }} that customers can see.</p>

            @if ($productErrors->isNotEmpty())
                <div class="alert alert-danger py-2 mb-3" role="alert">
                    <ul class="mb-0 ps-3">
                        @foreach ($productErrors as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="adm-picker">
                <label class="visually-hidden" for="pickerSearch">Find a product to add</label>
                <div class="adm-search">
                    <i class="bx bx-search" aria-hidden="true"></i>
                    <input class="form-control" type="search" id="pickerSearch" placeholder="Find a product to add" autocomplete="off"
                        role="combobox" aria-expanded="false" aria-controls="pickerResults" aria-autocomplete="list">
                </div>
                <ul class="adm-picker-results" id="pickerResults" role="listbox" aria-label="Products" hidden></ul>
            </div>

            <ol class="adm-picked" id="pickedList" aria-labelledby="pickedTitle"></ol>
            <div class="adm-empty adm-empty-sm" id="pickedEmpty" hidden>
                <i class="bx bx-package" aria-hidden="true"></i>
                <p>No products yet. Find one above to add it.</p>
            </div>
            <p class="visually-hidden" id="pickedStatus" aria-live="polite"></p>
        </div>
    </div>

    <div class="adm-form-side">
        <div class="card adm-panel">
            <input type="hidden" name="is_active" value="0">
            <div class="form-check form-switch mb-1">
                <input class="form-check-input" type="checkbox" role="switch" id="collectionActive" name="is_active" value="1" aria-describedby="collectionActiveHelp" @checked($active)>
                <label class="form-check-label" for="collectionActive">Show on the home page</label>
            </div>
            <div class="form-text mb-0" id="collectionActiveHelp">
                The home page shows the first {{ \App\Models\ProductList::HOME_LIMIT }} collections that are switched on and have products customers can see. Change the order on the Collections page.
            </div>
            @if ($collection)
                <p class="adm-home-state mt-3 mb-0 {{ $isOnHome ? 'is-on' : '' }}">
                    <i class="bx {{ $isOnHome ? 'bx-check-circle' : 'bx-info-circle' }}" aria-hidden="true"></i>
                    {{ $isOnHome ? 'On the home page now.' : 'Not on the home page now.' }}
                </p>
            @endif
        </div>
    </div>

    <div class="adm-form-actions">
        <a class="btn btn-secondary" href="{{ route('collections') }}">Cancel</a>
        <button class="btn btn-primary" type="submit">{{ $collection ? 'Save changes' : 'Add collection' }}</button>
    </div>
</form>

<script type="application/json" id="pickerData">@json(['products' => $catalogue, 'chosen' => $chosen])</script>

@push('scripts')
    <script src="{{ asset('assets/js/admin-forms.js') }}?v={{ filemtime(public_path('assets/js/admin-forms.js')) }}"></script>
    <script>
        (function () {
            const data = JSON.parse(document.getElementById('pickerData').textContent);
            const byId = new Map(data.products.map((product) => [product.id, product]));
            const chosen = data.chosen.filter((id) => byId.has(id));

            const list = document.getElementById('pickedList');
            const empty = document.getElementById('pickedEmpty');
            const count = document.getElementById('pickedCount');
            const status = document.getElementById('pickedStatus');
            const search = document.getElementById('pickerSearch');
            const results = document.getElementById('pickerResults');
            let active = -1;

            const thumb = (product) => {
                if (product.image) {
                    return Object.assign(document.createElement('img'), { src: product.image, alt: '', width: 40, height: 40, loading: 'lazy' });
                }
                const box = Object.assign(document.createElement('span'), { className: 'adm-thumb-empty' });
                box.innerHTML = '<i class="bx bx-package" aria-hidden="true"></i>';
                return box;
            };

            const iconButton = (icon, label, className, onClick) => {
                const button = Object.assign(document.createElement('button'), { type: 'button', className: `btn btn-icon ${className}`, title: label });
                button.setAttribute('aria-label', label);
                button.innerHTML = `<i class="bx ${icon}" aria-hidden="true"></i>`;
                button.addEventListener('click', onClick);
                return button;
            };

            const changed = () => list.dispatchEvent(new Event('change', { bubbles: true }));

            const draw = (focus) => {
                list.replaceChildren(...chosen.map((id, index) => {
                    const product = byId.get(id);
                    const row = Object.assign(document.createElement('li'), { className: 'adm-picked-row' });
                    row.dataset.id = id;
                    const input = Object.assign(document.createElement('input'), { type: 'hidden', name: 'products[]', value: id });
                    const num = Object.assign(document.createElement('span'), { className: 'adm-option-num', textContent: index + 1 });
                    const info = Object.assign(document.createElement('span'), { className: 'adm-product-info' });
                    info.append(Object.assign(document.createElement('span'), { className: 'adm-product-name', textContent: product.name }));
                    const meta = Object.assign(document.createElement('span'), { className: 'adm-product-meta', textContent: product.category || 'No category' });
                    info.append(meta);
                    if (product.hidden) {
                        info.append(Object.assign(document.createElement('span'), { className: 'badge bg-secondary adm-picked-badge', textContent: 'Hidden from customers' }));
                    }
                    const tools = Object.assign(document.createElement('span'), { className: 'adm-option-tools' });
                    const up = iconButton('bx-chevron-up', `Move ${product.name} up`, 'btn-secondary', () => move(index, -1, 'up'));
                    const down = iconButton('bx-chevron-down', `Move ${product.name} down`, 'btn-secondary', () => move(index, 1, 'down'));
                    up.disabled = index === 0;
                    down.disabled = index === chosen.length - 1;
                    up.dataset.dir = 'up';
                    down.dataset.dir = 'down';
                    tools.append(up, down, iconButton('bx-trash', `Remove ${product.name}`, 'btn-danger', () => remove(index)));
                    row.append(input, num, thumb(product), info, tools);
                    return row;
                }));

                empty.hidden = chosen.length > 0;
                count.textContent = chosen.length ? `(${chosen.length})` : '';
                if (focus) focus();
            };

            const move = (index, step, dir) => {
                const target = index + step;
                if (target < 0 || target >= chosen.length) return;
                [chosen[index], chosen[target]] = [chosen[target], chosen[index]];
                draw(() => {
                    const row = list.children[target];
                    const same = row.querySelector(`[data-dir="${dir}"]`);
                    (same.disabled ? row.querySelector(`[data-dir="${dir === 'up' ? 'down' : 'up'}"]`) : same).focus();
                });
                status.textContent = `${byId.get(chosen[target]).name} moved to position ${target + 1}.`;
                changed();
            };

            const remove = (index) => {
                const name = byId.get(chosen[index]).name;
                chosen.splice(index, 1);
                draw(() => {
                    const row = list.children[Math.min(index, chosen.length - 1)];
                    (row ? row.querySelector('.btn-danger') : search).focus();
                });
                status.textContent = `${name} removed.`;
                changed();
            };

            // Search: matching products by name or category, with those already added marked.
            const closeResults = () => {
                results.hidden = true;
                search.setAttribute('aria-expanded', 'false');
                search.removeAttribute('aria-activedescendant');
                active = -1;
            };

            const highlight = (index) => {
                const items = [...results.querySelectorAll('[role=option]:not([aria-disabled=true])')];
                if (!items.length) return;
                active = (index + items.length) % items.length;
                items.forEach((item, i) => item.classList.toggle('is-active', i === active));
                search.setAttribute('aria-activedescendant', items[active].id);
                items[active].scrollIntoView({ block: 'nearest' });
            };

            const add = (id) => {
                if (chosen.includes(id)) return;
                chosen.push(id);
                draw();
                status.textContent = `${byId.get(id).name} added, position ${chosen.length}.`;
                search.value = '';
                closeResults();
                search.focus();
                changed();
            };

            const showResults = () => {
                const term = search.value.trim().toLowerCase();
                if (!term) return closeResults();
                const matches = data.products.filter((product) => `${product.name} ${product.category || ''}`.toLowerCase().includes(term)).slice(0, 12);
                results.replaceChildren(...(matches.length ? matches.map((product) => {
                    const added = chosen.includes(product.id);
                    const item = Object.assign(document.createElement('li'), { className: 'adm-picker-item', id: `pick-${product.id}` });
                    item.setAttribute('role', 'option');
                    item.setAttribute('aria-selected', 'false');
                    if (added) item.setAttribute('aria-disabled', 'true');
                    const info = Object.assign(document.createElement('span'), { className: 'adm-product-info' });
                    info.append(Object.assign(document.createElement('span'), { className: 'adm-product-name', textContent: product.name }));
                    info.append(Object.assign(document.createElement('span'), { className: 'adm-product-meta', textContent: [product.category, product.hidden ? 'Hidden from customers' : ''].filter(Boolean).join(' · ') }));
                    item.append(thumb(product), info, Object.assign(document.createElement('span'), { className: 'adm-picker-state', textContent: added ? 'Added' : 'Add' }));
                    item.addEventListener('mousedown', (event) => event.preventDefault());
                    item.addEventListener('click', () => add(product.id));
                    return item;
                }) : [Object.assign(document.createElement('li'), { className: 'adm-picker-none', textContent: 'No products match.' })]));
                results.hidden = false;
                search.setAttribute('aria-expanded', 'true');
                highlight(0);
            };

            search.addEventListener('input', showResults);
            search.addEventListener('focus', showResults);
            search.addEventListener('blur', closeResults);
            search.addEventListener('keydown', (event) => {
                if (event.key === 'ArrowDown') { event.preventDefault(); results.hidden ? showResults() : highlight(active + 1); }
                if (event.key === 'ArrowUp') { event.preventDefault(); highlight(active - 1); }
                if (event.key === 'Escape') closeResults();
                if (event.key === 'Enter') {
                    // Enter adds the highlighted product, and never sends the form from this box.
                    event.preventDefault();
                    const item = results.querySelectorAll('[role=option]:not([aria-disabled=true])')[active];
                    if (!results.hidden && item) add(Number(item.id.replace('pick-', '')));
                }
            });

            draw();
        })();
    </script>
@endpush
