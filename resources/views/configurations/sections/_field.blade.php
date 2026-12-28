{{-- One labelled text field with its error and help. --}}
@php $fieldId = 'cfg_'.$name; @endphp
<div class="{{ $class ?? 'mb-4' }}">
    <label class="form-label" for="{{ $fieldId }}">{{ $label }}</label>
    <input class="form-control @error($name) is-invalid @enderror" type="{{ $type ?? 'text' }}" id="{{ $fieldId }}" name="{{ $name }}"
        value="{{ old($name, $value) }}" placeholder="{{ $placeholder ?? '' }}" autocomplete="off" @if (! $canEdit) disabled @endif
        @if (! empty($inputmode)) inputmode="{{ $inputmode }}" @endif
        aria-describedby="{{ $fieldId }}Help @error($name) {{ $fieldId }}Error @enderror" @error($name) aria-invalid="true" @enderror>
    @error($name)
        <div class="invalid-feedback" id="{{ $fieldId }}Error">{{ $message }}</div>
    @enderror
    @if (! empty($help))
        <div class="form-text" id="{{ $fieldId }}Help">{{ $help }}</div>
    @endif
</div>
