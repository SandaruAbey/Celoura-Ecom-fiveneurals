@php
    $heroPhoto = $config->hero_image && is_file(public_path('storage/home/'.$config->hero_image)) ? asset('storage/home/'.$config->hero_image) : null;
    $canCreate = auth()->user()->can('create_configuration_management');
    $canDelete = auth()->user()->can('delete_configuration_management');
@endphp

<form class="adm-settings-body" method="POST" action="{{ route('configurations.hero.update') }}" enctype="multipart/form-data" id="adEditForm" novalidate data-ad-unsaved="{{ $errors->any() ? 'dirty' : '' }}">
    @csrf
    <section class="card adm-panel">
        <h2 class="adm-panel-title mb-1">Main banner</h2>
        <p class="adm-panel-note mt-0 mb-4">The first slide at the top of the home page.</p>

        @include('configurations.sections._field', ['name' => 'hero_title', 'label' => 'Heading', 'value' => $config->hero_title, 'help' => 'Short works best: up to about 40 characters.'])
        <div class="mb-4">
            <label class="form-label" for="cfg_hero_description">Line under the heading</label>
            <textarea class="form-control @error('hero_description') is-invalid @enderror" id="cfg_hero_description" name="hero_description" rows="2" maxlength="200" @disabled(! $canEdit)>{{ old('hero_description', $config->hero_description) }}</textarea>
            @error('hero_description')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        @include('configurations.sections._field', ['name' => 'hero_image_link', 'label' => 'Shop Now button goes to', 'value' => $config->hero_image_link, 'placeholder' => '/search',
            'help' => 'A store page such as /category/cinnamon, or a full address. Leave empty for all products.'])

        <x-admin-image-field id="cfgHeroImage" name="image" label="Photo" :current="$heroPhoto" remove-name="remove_image" :max-mb="4"
            help="At least 1200 pixels wide. Without one, the built-in spice photo is used." />
    </section>
    @include('configurations.sections._actions')
</form>

<section class="card adm-panel" aria-labelledby="slidesTitle">
    <h2 class="adm-panel-title mb-1" id="slidesTitle">More slides</h2>
    <p class="adm-panel-note mt-0 mb-3">Photo-only slides after the main banner. Without any, a built-in second slide is shown.</p>

    @if ($banners->isNotEmpty())
        <ul class="adm-slide-list">
            @foreach ($banners as $banner)
                <li>
                    <img src="{{ asset('storage/banners/'.$banner->image) }}" alt="Slide {{ $loop->iteration }}" loading="lazy">
                    @if ($canDelete)
                        <form method="POST" action="{{ route('configurations.banner.remove', $banner->id) }}" onsubmit="return confirm('Remove this slide from the home page?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-icon btn-danger" type="submit" aria-label="Remove slide {{ $loop->iteration }}" title="Remove"><i class="bx bx-trash" aria-hidden="true"></i></button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
        {{ $banners->links('pagination::bootstrap-5') }}
    @endif

    @if ($canCreate)
        <form class="d-flex flex-wrap gap-3 align-items-end" method="POST" action="{{ route('configurations.banner.update') }}" enctype="multipart/form-data" novalidate>
            @csrf
            <div class="flex-grow-1" style="min-width: 240px">
                <label class="form-label" for="newSlide">Add a slide</label>
                <input class="form-control {{ $errors->has('image') && ! old('hero_title') ? 'is-invalid' : '' }}" type="file" id="newSlide" name="image" accept="image/jpeg,image/png,image/webp">
                @if ($errors->has('image') && ! old('hero_title'))<div class="invalid-feedback">{{ $errors->first('image') }}</div>@endif
            </div>
            <button class="btn btn-secondary" type="submit">Upload</button>
        </form>
    @endif
</section>
