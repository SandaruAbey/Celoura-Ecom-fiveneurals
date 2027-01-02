@props(['icon', 'label', 'param', 'options', 'current'])

<div class="sf-sort" data-sort-menu>
    <button class="sf-sort-btn" type="button" aria-expanded="false" aria-haspopup="true" aria-label="{{ $label }}: {{ $options[$current] }}" title="{{ $label }}: {{ $options[$current] }}">
        <i class="{{ $icon === 'sort' ? 'fi-rs-apps-sort' : 'fi-rs-apps' }}"></i>
        <span class="d-none d-sm-inline">{{ $label }}:</span>
        <span class="sf-sort-value">{{ $options[$current] }}</span>
        <i class="fi-rs-angle-small-down"></i>
    </button>
    <ul class="sf-sort-list">
        @foreach ($options as $value => $optionLabel)
            <li>
                <a class="@if ((string) $value === (string) $current) is-active @endif"
                    href="{{ request()->fullUrlWithQuery([$param => $value, 'page' => null]) }}">
                    @if ((string) $value === (string) $current)
                        <i class="fi-rs-check"></i>
                    @endif
                    {{ $optionLabel }}
                </a>
            </li>
        @endforeach
    </ul>
</div>
