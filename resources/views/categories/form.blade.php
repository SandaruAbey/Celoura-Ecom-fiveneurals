{{-- Add and edit use this form. $category is null when adding. --}}
@php
    $category = $category ?? null;
    $active = old('is_active', $category ? (int) $category->is_active : 1);
    $aiUrl = $category ? null : config('services.ai_chat.url');
@endphp

<form class="ad-form-grid" method="POST" enctype="multipart/form-data" novalidate id="adEditForm"
    data-ad-unsaved="{{ $errors->any() ? 'dirty' : '' }}" data-ad-save-label="{{ $category ? 'Save changes' : 'Add category' }}"
    action="{{ $category ? route('categories.update', $category->id) : route('categories.store') }}">
    @csrf

    <div class="card ad-panel">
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

    <div class="ad-form-side">
        <div class="card ad-panel">
            <x-admin-image-field id="categoryIcon" name="icon" label="Image" :current="($category->icon ?? null) ? asset('storage/icons/'.$category->icon) : null" remove-name="remove_icon" />

            @if ($aiUrl)
                <div class="ad-ai-note mt-3" id="aiHint" hidden>
                    <i class="bx bx-bot" aria-hidden="true"></i>
                    <span>Add an image and AI will suggest the details.</span>
                </div>
                <div class="ad-ai-note mt-3" id="aiLoading" role="status" hidden>
                    <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                    <span>Looking at the image...</span>
                </div>
            @endif
        </div>

        @if ($aiUrl)
            <div class="card ad-panel" id="aiSuggestions" hidden>
                <div class="ad-panel-head">
                    <h2 class="ad-panel-title">AI suggestions</h2>
                    <button class="btn-close" type="button" id="aiDismiss" aria-label="Dismiss suggestions"></button>
                </div>
                <dl class="ad-ai-list" id="aiSuggestionList"></dl>
                <button class="btn btn-secondary w-100" type="button" id="aiApply">Use these details</button>
            </div>
        @endif

        <div class="card ad-panel">
            <input type="hidden" name="is_active" value="0">
            <div class="form-check form-switch mb-1">
                <input class="form-check-input" type="checkbox" role="switch" id="categoryActive" name="is_active" value="1" aria-describedby="categoryActiveHelp" @checked($active)>
                <label class="form-check-label" for="categoryActive">Show on the store</label>
            </div>
            <div class="form-text mb-0" id="categoryActiveHelp">When off, this category leaves the store's menus and its page closes.</div>
        </div>
    </div>

    <div class="ad-form-actions">
        <a class="btn btn-secondary" href="{{ route('categories') }}">Cancel</a>
        <button class="btn btn-primary" type="submit">{{ $category ? 'Save changes' : 'Add category' }}</button>
    </div>
</form>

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

        })();
    </script>

    @if ($aiUrl)
        @include('categories.ai-script', ['aiUrl' => $aiUrl])
    @endif
@endpush
