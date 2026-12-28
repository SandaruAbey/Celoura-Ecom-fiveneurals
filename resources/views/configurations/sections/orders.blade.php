<form class="adm-settings-body" method="POST" action="{{ route('configurations.threshold.update') }}" id="adEditForm" novalidate data-ad-unsaved="{{ $errors->any() ? 'dirty' : '' }}">
    @csrf
    @method('PUT')
    <section class="card adm-panel">
        <h2 class="adm-panel-title mb-1">Order minimum</h2>
        <p class="adm-panel-note mt-0 mb-4">Customers cannot check out below this amount, before delivery. Useful when shipping abroad costs more than small orders earn.</p>
        <label class="form-label" for="cfg_minimum_spent">Minimum order</label>
        <div class="input-group @error('minimum_spent') has-validation @enderror" style="max-width: 320px">
            <span class="input-group-text">{{ $base->code }}</span>
            <input class="form-control @error('minimum_spent') is-invalid @enderror" type="text" inputmode="decimal" id="cfg_minimum_spent" name="minimum_spent"
                value="{{ old('minimum_spent', $config->minimum_spent ? rtrim(rtrim(number_format((float) $config->minimum_spent, 2, '.', ''), '0'), '.') : '') }}" placeholder="No minimum"
                @if (! $canEdit) disabled @endif aria-describedby="cfg_minimum_spentHelp @error('minimum_spent') cfg_minimum_spentError @enderror">
            @error('minimum_spent')
                <div class="invalid-feedback" id="cfg_minimum_spentError">{{ $message }}</div>
            @enderror
        </div>
        <div class="form-text" id="cfg_minimum_spentHelp">
            Leave empty for no minimum.
            @if ($config->minimum_spent && $currencies->count() > 1)
                Customers see it in their currency:
                {{ $currencies->reject->is_base->map(fn ($currency) => $currency->format($currency->convert($config->minimum_spent, round: false)))->join(', ') }}.
            @endif
        </div>
    </section>
    @include('configurations.sections._actions')
</form>
