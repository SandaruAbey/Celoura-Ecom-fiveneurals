<div class="page-header breadcrumb-wrap no-print">
    <div class="container">
        <div class="breadcrumb">
            <a href="/" rel="nofollow"><i class="fi-rs-home mr-5"></i>Home</a>
            @foreach ($trail as $label => $url)
                <span></span>
                @if ($url)
                    <a href="{{ $url }}">{{ $label }}</a>
                @else
                    {{ $label }}
                @endif
            @endforeach
        </div>
    </div>
</div>
