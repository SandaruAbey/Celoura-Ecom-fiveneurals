<ol class="sf-order-steps">
    @foreach ($order->steps() as $step)
        <li class="{{ $step['done'] ? 'is-done' : '' }}">
            <span class="sf-order-step-mark">@if ($step['done'])@include('layouts.partials.sf-icon', ['name' => 'check'])@endif</span>
            <span>
                {{ $step['label'] }}
                @if ($step['date'])<small>{{ $step['date']->format('j F Y') }}</small>@endif
            </span>
        </li>
    @endforeach
</ol>
