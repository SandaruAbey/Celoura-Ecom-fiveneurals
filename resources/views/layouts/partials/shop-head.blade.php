@php
    $tags = $tags ?? collect();
@endphp

<div class="page-header mt-30 mb-40">
    <div class="container">
        <div class="archive-header">
            <div class="row align-items-center gy-3">
                <div class="col-xl-4">
                    <h1 class="mb-15">{{ $title }}</h1>
                    <div class="breadcrumb">
                        <a href="/" rel="nofollow"><i class="fi-rs-home mr-5"></i>Home</a>
                        @foreach ($crumbs as $crumbLabel => $crumbUrl)
                            <span></span>
                            @if ($crumbUrl)
                                <a href="{{ $crumbUrl }}">{{ $crumbLabel }}</a>
                            @else
                                {{ $crumbLabel }}
                            @endif
                        @endforeach
                    </div>
                    @if (! empty($description))
                        <p class="mt-10 mb-0 font-sm text-muted">{{ $description }}</p>
                    @endif
                </div>
                @if ($tags->isNotEmpty())
                    <div class="col-xl-8 text-xl-end">
                        <ul class="tags-list">
                            @foreach ($tags as $tag)
                                <li class="hover-up @if ($tag['active']) active @endif">
                                    <a href="{{ $tag['url'] }}">
                                        @if ($tag['active'])
                                            <i class="fi-rs-cross mr-10"></i>
                                        @endif
                                        {{ $tag['label'] }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
