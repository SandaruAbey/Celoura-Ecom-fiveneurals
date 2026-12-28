{{-- One image with a preview and a size check before uploading. Used by the admin forms, with public/assets/js/admin-forms.js. --}}
@props([
    'id',
    'name',
    'label' => 'Image',
    'current' => null,
    'removeName' => null,
    'removeLabel' => 'Remove this image',
    'maxMb' => 2,
    'help' => null,
])

<label class="form-label" for="{{ $id }}">{{ $label }}</label>

<div @class(['adm-image-preview', 'is-empty' => ! $current]) id="{{ $id }}Preview">
    <img id="{{ $id }}Image" alt="" @if ($current) src="{{ $current }}" @else hidden @endif>
    <i class="bx bx-image-alt" id="{{ $id }}Empty" aria-hidden="true" @if ($current) hidden @endif></i>
</div>

<input class="form-control @error($name) is-invalid @enderror" type="file" id="{{ $id }}" name="{{ $name }}" data-ad-image data-max-mb="{{ $maxMb }}"
    accept="image/jpeg,image/png,image/webp,image/gif" aria-describedby="{{ $id }}Help @error($name) {{ $id }}Error @enderror" @error($name) aria-invalid="true" @enderror>
@error($name)
    <div class="invalid-feedback" id="{{ $id }}Error">{{ $message }}</div>
@enderror
<div class="invalid-feedback" id="{{ $id }}TooLarge" hidden>This image is too large. The limit is {{ $maxMb }} MB.</div>
<div class="form-text" id="{{ $id }}Help">{{ $help ?? "A square image works best. JPG, PNG or WebP, up to {$maxMb} MB." }}</div>

@if ($current && $removeName)
    <div class="form-check mt-3">
        <input class="form-check-input" type="checkbox" id="{{ $id }}Remove" name="{{ $removeName }}" value="1" @checked(old($removeName))>
        <label class="form-check-label" for="{{ $id }}Remove">{{ $removeLabel }}</label>
    </div>
@endif
