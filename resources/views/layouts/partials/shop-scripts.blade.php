<script>
    (function () {
        // Sort and Show menus open on click and close on an outside click or Escape.
        const menus = Array.from(document.querySelectorAll('[data-sort-menu]'));
        const closeMenus = function (except) {
            menus.forEach(function (menu) {
                if (menu !== except) {
                    menu.classList.remove('is-open');
                    menu.querySelector('.sf-sort-btn').setAttribute('aria-expanded', 'false');
                }
            });
        };
        menus.forEach(function (menu) {
            menu.querySelector('.sf-sort-btn').addEventListener('click', function () {
                closeMenus(menu);
                const open = menu.classList.toggle('is-open');
                this.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        });
        document.addEventListener('click', function (event) {
            if (! event.target.closest('[data-sort-menu]')) {
                closeMenus();
            }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeMenus();
            }
        });

        // Wide screens apply a ticked filter at once. In the phone panel, Apply Filters does it.
        const form = document.getElementById('filterForm');
        const wide = window.matchMedia('(min-width: 1200px)');
        form.querySelectorAll('[data-auto-submit]').forEach(function (input) {
            input.addEventListener('change', function () {
                if (wide.matches) {
                    form.submit();
                }
            });
        });

        // Price range: two sliders on one track, kept in step with the typed From and To values.
        const range = document.getElementById('sfPriceRange');
        const minSlider = document.getElementById('minPriceSlider');
        const maxSlider = document.getElementById('maxPriceSlider');
        const minInput = document.getElementById('minPriceInput');
        const maxInput = document.getElementById('maxPriceInput');
        const lowest = Number(minSlider.min);
        const highest = Number(minSlider.max);
        const span = Math.max(1, highest - lowest);

        const fitInput = function (input) {
            input.style.width = (String(input.value).length + 0.2) + 'ch';
        };
        const showValues = function () {
            minInput.value = minSlider.value;
            maxInput.value = maxSlider.value;
            fitInput(minInput);
            fitInput(maxInput);
            range.style.setProperty('--sf-range-fill', (maxSlider.value - lowest) / span);
            // Keeps the lower handle reachable when both sit at the top of the range.
            minSlider.style.zIndex = Number(minSlider.value) > lowest + span / 2 ? 3 : 1;
        };
        minSlider.addEventListener('input', function () {
            if (Number(minSlider.value) >= Number(maxSlider.value)) {
                minSlider.value = Number(maxSlider.value) - 1;
            }
            showValues();
        });
        maxSlider.addEventListener('input', function () {
            if (Number(maxSlider.value) <= Number(minSlider.value)) {
                maxSlider.value = Number(minSlider.value) + 1;
            }
            showValues();
        });
        minInput.addEventListener('change', function () {
            minSlider.value = Math.min(Number(minInput.value), Number(maxSlider.value) - 1);
            showValues();
        });
        maxInput.addEventListener('change', function () {
            maxSlider.value = Math.max(Number(maxInput.value), Number(minSlider.value) + 1);
            showValues();
        });
        showValues();

        // Whichever column is shorter holds until the longer one ends. A column taller than the screen
        // scrolls with the page, holds at its bottom edge going down, then moves back with the page
        // and holds under the nav going up.
        const navClearance = 100;
        const columns = Array.from(document.querySelectorAll('[data-shop-hold]')).map(function (element) {
            return { element: element, offset: navClearance };
        });
        let lastScroll = window.scrollY;
        const place = function () {
            const moved = window.scrollY - lastScroll;
            lastScroll = window.scrollY;
            columns.forEach(function (column) {
                if (! wide.matches) {
                    column.element.style.top = '';
                    return;
                }
                const lowestOffset = Math.min(navClearance, window.innerHeight - column.element.offsetHeight);
                column.offset = Math.min(navClearance, Math.max(lowestOffset, column.offset - moved));
                column.element.style.top = column.offset + 'px';
            });
        };
        window.addEventListener('scroll', place, { passive: true });
        window.addEventListener('resize', place);
        place();
        document.addEventListener('sf:column-resized', place);

        // Long category lists stay short on wide screens, so the side column can still hold.
        const moreCategories = document.getElementById('sfCatMore');
        moreCategories?.addEventListener('click', function () {
            const expanded = this.previousElementSibling.classList.toggle('is-expanded');
            this.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            this.querySelector('span').textContent = expanded ? 'Show less' : this.dataset.moreLabel;
            place();
        });
    })();
</script>
