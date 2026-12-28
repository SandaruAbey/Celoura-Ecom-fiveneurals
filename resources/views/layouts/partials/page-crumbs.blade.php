@php
    $pageTitle = $title ?? array_key_last($trail ?? ['Page' => null]);
@endphp

<div class="site-breadcrumb celoura-breadcrumb no-print">
    <div class="container">
        <div class="site-breadcrumb-wrap">
            @if ($pageTitle)
                <h1 class="breadcrumb-title">{{ $pageTitle }}</h1>
            @endif
            <ul class="breadcrumb-menu">
                <li><a href="{{ url('/') }}"><i class="fa-solid fa-house me-1"></i>Home</a></li>
                @foreach ($trail as $label => $url)
                    <li class="active">
                        @if ($url)
                            <a href="{{ $url }}">{{ $label }}</a>
                        @else
                            {{ $label }}
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</div>
