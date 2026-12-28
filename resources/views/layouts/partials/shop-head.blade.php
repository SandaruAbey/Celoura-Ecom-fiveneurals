@php
    $tags = $tags ?? collect();
@endphp

<div class="site-breadcrumb celoura-breadcrumb mb-4 no-print">
    <div class="container">
        <div class="site-breadcrumb-wrap">
            <div class="row align-items-center gy-3">
                <div class="{{ $tags->isNotEmpty() ? 'col-xl-5' : 'col-12' }}">
                    <h1 class="breadcrumb-title mb-2">{{ $title }}</h1>
                    <ul class="breadcrumb-menu mb-0">
                        <li><a href="{{ url('/') }}"><i class="fa-solid fa-house me-1"></i>Home</a></li>
                        @foreach ($crumbs as $crumbLabel => $crumbUrl)
                            <li class="active">
                                @if ($crumbUrl)
                                    <a href="{{ $crumbUrl }}">{{ $crumbLabel }}</a>
                                @else
                                    {{ $crumbLabel }}
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    @if (! empty($description))
                        <p class="mt-2 mb-0 small text-muted">{{ $description }}</p>
                    @endif
                </div>
                @if ($tags->isNotEmpty())
                    <div class="col-xl-7 text-xl-end">
                        <div class="d-flex flex-wrap gap-2 justify-content-xl-end">
                            @foreach ($tags as $tag)
                                <a href="{{ $tag['url'] }}" class="celoura-tag-pill {{ $tag['active'] ? 'is-active' : '' }}">
                                    @if ($tag['active'])
                                        <i class="fa-solid fa-xmark me-1"></i>
                                    @endif
                                    {{ $tag['label'] }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
