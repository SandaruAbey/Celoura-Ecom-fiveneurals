<form class="adm-settings-body" method="POST" action="{{ route('configurations.social') }}" id="adEditForm" novalidate data-ad-unsaved="{{ $errors->any() ? 'dirty' : '' }}">
    @csrf
    @method('PUT')
    <section class="card adm-panel">
        <h2 class="adm-panel-title mb-1">Social links</h2>
        <p class="adm-panel-note mt-0 mb-4">Each one filled in shows as an icon in the store footer. Leave a box empty to hide it.</p>
        @foreach ($social as $field => $label)
            @include('configurations.sections._field', ['name' => $field, 'type' => 'url', 'label' => $label, 'value' => $config->{$field}, 'placeholder' => 'https://', 'class' => $loop->last ? 'mb-0' : 'mb-4'])
        @endforeach
    </section>
    @include('configurations.sections._actions')
</form>
