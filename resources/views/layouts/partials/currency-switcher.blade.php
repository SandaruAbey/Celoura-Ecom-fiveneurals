{{-- The customer's currency. Shown only when more than one is on. $place names the copy (header or bar). --}}
@php $offered = \App\Models\Currency::offered(); @endphp
@if ($offered->count() > 1)
    <form class="sf-currency sf-currency-{{ $place }}" method="POST" action="{{ route('currency.switch') }}">
        @csrf
        <label class="visually-hidden" for="sfCurrency{{ ucfirst($place) }}">Currency</label>
        <select class="sf-currency-select" id="sfCurrency{{ ucfirst($place) }}" name="code" onchange="this.form.submit()">
            @foreach ($offered as $option)
                <option value="{{ $option->code }}" @selected(money()->currency()->code === $option->code)>{{ $option->code }} {{ $option->symbol !== $option->code ? $option->symbol : '' }}</option>
            @endforeach
        </select>
        <noscript><button class="sf-currency-go" type="submit">Change</button></noscript>
    </form>
@endif
