<form class="adm-settings-body" method="POST" action="{{ route('configurations.whatsapp.update') }}" id="adEditForm" novalidate data-ad-unsaved="{{ $errors->any() ? 'dirty' : '' }}">
    @csrf
    @method('PUT')
    <section class="card adm-panel">
        <h2 class="adm-panel-title mb-1">WhatsApp</h2>
        <p class="adm-panel-note mt-0 mb-4">Customers see a WhatsApp button on every store page and can message this number.</p>
        @include('configurations.sections._field', ['name' => 'whatsapp_number', 'type' => 'tel', 'inputmode' => 'tel', 'label' => 'WhatsApp number', 'value' => $config->whatsapp_number, 'placeholder' => '94 77 123 4567', 'class' => 'mb-0',
            'help' => 'With the country code, without the +. Spaces are fine. Leave empty to hide the button.'])
        @if ($config->whatsapp_number)
            <p class="adm-panel-note mt-3 mb-0">
                <a href="https://wa.me/{{ $config->whatsapp_number }}" target="_blank" rel="noopener">Test the chat link</a> to check it opens the right number.
            </p>
        @endif
    </section>
    @include('configurations.sections._actions')
</form>
