@php
    $heroPhoto = $config->hero_image && is_file(public_path('storage/home/' . $config->hero_image))
        ? asset('storage/home/' . $config->hero_image)
        : null;
    $heroLink = $config->hero_image_link ?: route('search');

    $slides = [[
        'title' => $config->hero_title ?: 'Fresh Organic Products from Ceylon',
        'text' => $config->hero_description ?: "Discover premium spices and teas from Sri Lanka's finest organic farms.",
        'link' => $heroLink,
        'photo' => $heroPhoto ?? asset('assets/img/storefront/hero-spices-1920.jpg'),
        'srcset' => $heroPhoto ? null : asset('assets/img/storefront/hero-spices-960.jpg') . ' 960w, ' . asset('assets/img/storefront/hero-spices-1920.jpg') . ' 1920w',
    ]];

    foreach ($banners as $banner) {
        if (is_file(public_path('storage/banners/' . $banner->image))) {
            $slides[] = ['photo' => asset('storage/banners/' . $banner->image)];
        }
    }

    // Banners from the admin panel replace this built-in slide.
    if (count($slides) === 1) {
        $slides[] = [
            'title' => 'Pure Ceylon Spices',
            'text' => 'Cinnamon, cardamom, cloves and more from Sri Lanka.',
            'link' => route('search'),
            'photo' => asset('assets/img/storefront/hero-spoons-1920.jpg'),
            'srcset' => asset('assets/img/storefront/hero-spoons-960.jpg') . ' 960w, ' . asset('assets/img/storefront/hero-spoons-1920.jpg') . ' 1920w',
            'photoClass' => 'is-left',
        ];
    }

    // Each photo shows its own spice, so a card only appears for a category that has a matching photo.
    $promoPhotos = ['cinnamon' => 'cinnamon', 'cardamom' => 'cardamom', 'black-pepper' => 'pepper'];
    $promoCategories = $navCategories->filter(fn ($category) => isset($promoPhotos[$category->slug]))->take(3)->values();
@endphp

<section class="sf-hero" aria-label="Featured">
    <div class="sf-container">
        <div class="sf-slider carousel slide carousel-fade" id="sfHeroSlider" aria-roledescription="carousel" data-sf-slider>
            <div class="carousel-inner">
                @foreach ($slides as $slide)
                    <div class="carousel-item @if ($loop->first) active @endif">
                        <div class="sf-slide">
                            <img class="sf-slide-photo {{ $slide['photoClass'] ?? '' }}" src="{{ $slide['photo'] }}"
                                @if (! empty($slide['srcset'])) srcset="{{ $slide['srcset'] }}" sizes="(max-width: 1610px) 100vw, 1586px" @endif
                                alt="" @if ($loop->first) fetchpriority="high" @endif>
                            @if (! empty($slide['title']))
                                <div class="sf-slide-content">
                                    @php($titleTag = $loop->first ? 'h1' : 'h2')
                                    <{{ $titleTag }} class="sf-slide-title @if (\Illuminate\Support\Str::length($slide['title']) > 22) is-long @endif">{{ $slide['title'] }}</{{ $titleTag }}>
                                    <p class="sf-slide-text @if (\Illuminate\Support\Str::length($slide['text']) > 36) is-long @endif">{{ $slide['text'] }}</p>
                                    <a class="sf-hero-btn" href="{{ $slide['link'] }}">Shop Now @include('layouts.partials.sf-icon', ['name' => 'arrow-right'])</a>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <button class="sf-slider-arrow is-prev" type="button" data-bs-target="#sfHeroSlider" data-bs-slide="prev" aria-label="Previous slide">
                @include('layouts.partials.sf-icon', ['name' => 'chevron-left'])
            </button>
            <button class="sf-slider-arrow is-next" type="button" data-bs-target="#sfHeroSlider" data-bs-slide="next" aria-label="Next slide">
                @include('layouts.partials.sf-icon', ['name' => 'chevron-right'])
            </button>

            <div class="carousel-indicators sf-slider-dots">
                @foreach ($slides as $slide)
                    <button type="button" data-bs-target="#sfHeroSlider" data-bs-slide-to="{{ $loop->index }}"
                        @if ($loop->first) class="active" aria-current="true" @endif
                        aria-label="Go to slide {{ $loop->iteration }}"></button>
                @endforeach
            </div>
        </div>
    </div>
</section>

<script>
    // Computers: slides change by themselves, and wait while the customer is using the slider.
    // Phones, and people who ask for less motion: slides only change when swiped or tapped.
    document.addEventListener('DOMContentLoaded', function () {
        var element = document.querySelector('[data-sf-slider]');
        var slider = new bootstrap.Carousel(element, { interval: false, ride: false, touch: true });
        var changesByItself = window.matchMedia('(min-width: 768px) and (prefers-reduced-motion: no-preference)').matches;
        var isHovering = false;
        var timer = null;

        function schedule() {
            clearTimeout(timer);
            if (! changesByItself) {
                return;
            }
            timer = setTimeout(function () {
                if (isHovering || document.hidden || element.querySelector(':focus-visible')) {
                    schedule();
                } else {
                    slider.next();
                }
            }, 6000);
        }

        element.addEventListener('mouseenter', function () { isHovering = true; });
        element.addEventListener('mouseleave', function () { isHovering = false; });
        element.addEventListener('slid.bs.carousel', schedule);

        schedule();
    });
</script>

@if ($promoCategories->isNotEmpty())
    <div class="sf-container">
        <section class="sf-promos" aria-label="Shop by spice">
            @foreach ($promoCategories as $promoCategory)
                <a class="sf-promo" href="{{ route('category.filter', $promoCategory->slug) }}">
                    <div class="sf-promo-text">
                        <h4 class="sf-promo-title">Premium {{ $promoCategory->name }} from Ceylon's Farms</h4>
                        <span class="sf-btn-xs">Shop Now @include('layouts.partials.sf-icon', ['name' => 'arrow-right'])</span>
                    </div>
                    @php($promoPhoto = 'assets/img/storefront/promo-' . $promoPhotos[$promoCategory->slug])
                    <div class="sf-promo-media">
                        <img class="sf-promo-photo" src="{{ asset($promoPhoto . '-960.jpg') }}"
                            srcset="{{ asset($promoPhoto . '-480.jpg') }} 480w, {{ asset($promoPhoto . '-960.jpg') }} 960w"
                            sizes="(max-width: 991.98px) 44vw, 15vw" alt="" loading="lazy">
                    </div>
                </a>
            @endforeach
        </section>
    </div>
@endif
