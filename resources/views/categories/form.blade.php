{{-- Add and edit use this form. $category is null when adding. --}}
@php
    $category = $category ?? null;
    $active = old('is_active', $category ? (int) $category->is_active : 1);
    $aiUrl = $category ? null : config('services.ai_chat.url');
@endphp

<form class="adm-form-grid" method="POST" enctype="multipart/form-data" novalidate id="adEditForm"
    data-ad-unsaved="{{ $errors->any() ? 'dirty' : '' }}" data-ad-save-label="{{ $category ? 'Save changes' : 'Add category' }}"
    action="{{ $category ? route('categories.update', $category->id) : route('categories.store') }}">
    @csrf

    <div class="card adm-panel">
        <div class="mb-4">
            <label class="form-label" for="categoryName">Name <span class="starRequired" aria-hidden="true">*</span></label>
            <input class="form-control @error('name') is-invalid @enderror" type="text" id="categoryName" name="name" value="{{ old('name', $category->name ?? '') }}"
                required maxlength="255" autocomplete="off" @error('name') aria-describedby="categoryNameError" aria-invalid="true" @enderror @unless ($category) autofocus @endunless>
            @error('name')
                <div class="invalid-feedback" id="categoryNameError">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-4">
            <label class="form-label" for="categorySlug">Web address</label>
            <div class="input-group @error('slug') has-validation @enderror">
                <span class="input-group-text">/category/</span>
                <input class="form-control @error('slug') is-invalid @enderror" type="text" id="categorySlug" name="slug" value="{{ old('slug', $category->slug ?? '') }}"
                    maxlength="255" autocomplete="off" aria-describedby="categorySlugHelp @error('slug') categorySlugError @enderror" @error('slug') aria-invalid="true" @enderror>
                @error('slug')
                    <div class="invalid-feedback" id="categorySlugError">{{ $message }}</div>
                @enderror
            </div>
            <div class="form-text" id="categorySlugHelp">
                @if ($category)
                    Stays the same when you rename the category. Changing it breaks any links already shared.
                @else
                    Filled in from the name. You can change it.
                @endif
            </div>
        </div>

        <div>
            <div class="d-flex align-items-center justify-content-between">
                <label class="form-label" for="categoryDescription">Description</label>
                @if ($aiUrl)
                    <button class="btn btn-link btn-sm p-0" type="button" id="aiGenerate" hidden>
                        <i class="bx bx-bot me-1" aria-hidden="true"></i>Write with AI
                    </button>
                @endif
            </div>
            <textarea class="form-control @error('description') is-invalid @enderror" id="categoryDescription" name="description" rows="6" maxlength="2000"
                @error('description') aria-describedby="categoryDescriptionError" aria-invalid="true" @enderror>{{ old('description', $category->description ?? '') }}</textarea>
            @error('description')
                <div class="invalid-feedback" id="categoryDescriptionError">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="adm-form-side">
        @php
            $iconGroups = \App\Support\CategoryIcons::grouped();
            $iconOptions = \App\Support\CategoryIcons::all();
            $selectedIconClass = old('icon_class', $category->icon_class ?? '');
        @endphp
        <div class="card adm-panel">
            <label class="form-label d-flex align-items-center justify-content-between mb-2">
                <span>Category Icon <span class="text-muted fw-normal">({{ count($iconOptions) }} icons)</span></span>
                <span class="small d-inline-flex align-items-center gap-1 text-muted" id="selectedIconPreview">
                    @if ($selectedIconClass)
                        <i class="{{ $selectedIconClass }}" style="color: #F82BA9;" aria-hidden="true"></i>
                        <span id="selectedIconLabel">{{ $iconOptions[$selectedIconClass] ?? $selectedIconClass }}</span>
                    @else
                        <span id="selectedIconLabel">None selected</span>
                    @endif
                </span>
            </label>
            <input type="hidden" name="icon_class" id="categoryIconClass" value="{{ $selectedIconClass }}">

            <div class="d-flex gap-2 mb-2">
                <input type="search" class="form-control form-control-sm" id="catIconSearch" placeholder="Search icons (e.g. gift, mobile, shoe, cake)..." autocomplete="off">
                <select class="form-select form-select-sm" id="catIconGroup" style="max-width: 145px;" aria-label="Filter icon group">
                    <option value="">All groups</option>
                    @foreach (array_keys($iconGroups) as $groupName)
                        <option value="{{ $groupName }}">{{ $groupName }}</option>
                    @endforeach
                </select>
            </div>

            <div class="d-grid gap-2" style="grid-template-columns: repeat(4, minmax(0, 1fr)); max-height: 290px; overflow-y: auto; padding: 2px;" id="catIconPicker">
                @foreach ($iconGroups as $groupName => $icons)
                    @foreach ($icons as $iconClass => $iconLabel)
                        <button type="button"
                            class="btn btn-sm d-flex flex-column align-items-center justify-content-center py-2 px-1 js-cat-icon-btn {{ $selectedIconClass === $iconClass ? 'btn-primary' : 'btn-outline-secondary' }}"
                            data-icon-class="{{ $iconClass }}"
                            data-icon-label="{{ $iconLabel }}"
                            data-icon-group="{{ $groupName }}"
                            data-icon-search="{{ strtolower($iconLabel . ' ' . $groupName . ' ' . str_replace(['fa-solid', 'fa-'], '', $iconClass)) }}"
                            title="{{ $iconLabel }} ({{ $groupName }})">
                            <i class="{{ $iconClass }}" style="font-size: 18px;" aria-hidden="true"></i>
                            <span class="text-truncate w-100 mt-1" style="font-size: 10px;">{{ $iconLabel }}</span>
                        </button>
                    @endforeach
                @endforeach
            </div>
            <p class="small text-muted text-center my-2" id="catIconEmpty" hidden>No matching icons found.</p>

            <div class="d-flex justify-content-between align-items-center mt-2">
                <span class="form-text m-0">Shown in category carousels &amp; menus.</span>
                <button type="button" class="btn btn-link btn-sm p-0 text-muted" id="clearCatIcon">Clear</button>
            </div>
            @error('icon_class')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <div class="card adm-panel">
            <x-admin-image-field id="categoryIcon" name="icon" label="Custom Icon Image (Optional)" :current="($category->icon ?? null) ? asset('storage/icons/'.$category->icon) : null" remove-name="remove_icon" />

            @if ($aiUrl)
                <div class="adm-ai-note mt-3" id="aiHint" hidden>
                    <i class="bx bx-bot" aria-hidden="true"></i>
                    <span>Add an image and AI will suggest the details.</span>
                </div>
                <div class="adm-ai-note mt-3" id="aiLoading" role="status" hidden>
                    <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                    <span>Looking at the image...</span>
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
            <input type="hidden" name="is_active" value="0">
            <div class="form-check form-switch mb-1">
                <input class="form-check-input" type="checkbox" role="switch" id="categoryActive" name="is_active" value="1" aria-describedby="categoryActiveHelp" @checked($active)>
                <label class="form-check-label" for="categoryActive">Show on the store</label>
            </div>
            <div class="form-text mb-0" id="categoryActiveHelp">When off, this category leaves the store's menus and its page closes.</div>
        </div>
    </div>

    <div class="adm-form-actions">
        <a class="btn btn-secondary" href="{{ route('categories') }}">Cancel</a>
        <button class="btn btn-primary" type="submit">{{ $category ? 'Save changes' : 'Add category' }}</button>
    </div>
</form>

@push('styles')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
@endpush

@push('scripts')
    <script src="{{ asset('assets/js/admin-forms.js') }}?v={{ filemtime(public_path('assets/js/admin-forms.js')) }}"></script>
    <script>
        (function () {
            const name = document.getElementById('categoryName');
            const slug = document.getElementById('categorySlug');
            const makeSlug = (text) => text.toLowerCase().trim().replace(/[^a-z0-9\s-]/g, '').replace(/[\s-]+/g, '-').replace(/^-|-$/g, '');

            // A new category's address follows its name until someone types their own.
            // An existing one never changes by itself, because links to it may already be shared.
            let follow = @json(! $category) && slug.value === '';
            name.addEventListener('input', () => { if (follow) slug.value = makeSlug(name.value); });
            slug.addEventListener('input', () => { follow = false; });
            slug.addEventListener('blur', () => { slug.value = makeSlug(slug.value); });

            // Category icon picker with live search + group filter
            const iconInput = document.getElementById('categoryIconClass');
            const iconPreview = document.getElementById('selectedIconPreview');
            const iconSearch = document.getElementById('catIconSearch');
            const iconGroup = document.getElementById('catIconGroup');
            const iconEmpty = document.getElementById('catIconEmpty');
            const buttons = Array.from(document.querySelectorAll('.js-cat-icon-btn'));

            const renderPreview = (cls, lbl) => {
                if (!iconPreview) return;
                if (cls) {
                    iconPreview.innerHTML = '';
                    const i = document.createElement('i');
                    i.className = cls;
                    i.style.color = '#F82BA9';
                    i.setAttribute('aria-hidden', 'true');
                    const span = document.createElement('span');
                    span.id = 'selectedIconLabel';
                    span.textContent = lbl || cls;
                    iconPreview.append(i, span);
                } else {
                    iconPreview.innerHTML = '<span id="selectedIconLabel">None selected</span>';
                }
            };

            const filterIcons = () => {
                const q = (iconSearch?.value || '').trim().toLowerCase();
                const g = iconGroup?.value || '';
                let visible = 0;
                buttons.forEach((btn) => {
                    const matchGroup = !g || btn.dataset.iconGroup === g;
                    const matchQuery = !q || (btn.dataset.iconSearch || '').includes(q);
                    const show = matchGroup && matchQuery;
                    btn.classList.toggle('d-none', !show);
                    if (show) visible++;
                });
                if (iconEmpty) iconEmpty.hidden = visible > 0;
            };

            iconSearch?.addEventListener('input', filterIcons);
            iconGroup?.addEventListener('change', filterIcons);

            buttons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    const cls = btn.dataset.iconClass || '';
                    const lbl = btn.dataset.iconLabel || 'None selected';
                    if (iconInput) iconInput.value = cls;
                    renderPreview(cls, lbl);
                    buttons.forEach((b) => {
                        b.classList.toggle('btn-primary', b === btn);
                        b.classList.toggle('btn-outline-secondary', b !== btn);
                    });
                });
            });
            document.getElementById('clearCatIcon')?.addEventListener('click', () => {
                if (iconInput) iconInput.value = '';
                renderPreview('', 'None selected');
                buttons.forEach((b) => {
                    b.classList.remove('btn-primary');
                    b.classList.add('btn-outline-secondary');
                });
            });
        })();
    </script>

    @if ($aiUrl)
        @include('categories.ai-script', ['aiUrl' => $aiUrl])
    @endif
@endpush
