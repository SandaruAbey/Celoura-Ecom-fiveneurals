<script>
    document.addEventListener('DOMContentLoaded', function () {
        let searchTimeout;
        let currentSuggestionIndex = -1;
        let suggestions = [];
        const searchInput = document.getElementById('searchInput');
        const dropdown = document.getElementById('suggestionsDropdown');
        const icons = {
            box: @json(trim(view('layouts.partials.sf-icon', ['name' => 'box'])->render())),
            tag: @json(trim(view('layouts.partials.sf-icon', ['name' => 'tag'])->render())),
            search: @json(trim(view('layouts.partials.sf-icon', ['name' => 'search'])->render())),
        };

        if (! searchInput || ! dropdown) {
            return;
        }

        // Product and category names come from the database, so they must never be read as HTML.
        const safe = function (value) {
            const holder = document.createElement('div');
            holder.textContent = value ?? '';
            return holder.innerHTML.replace(/"/g, '&quot;');
        };

        searchInput.addEventListener('input', function () {
            const query = this.value.trim();
            clearTimeout(searchTimeout);

            if (query.length < 2) {
                hideDropdown();
                return;
            }

            searchTimeout = setTimeout(function () {
                fetchSuggestions(query);
            }, 300);
        });

        searchInput.addEventListener('keydown', function (e) {
            const items = dropdown.querySelectorAll('.suggestion-item');

            switch (e.key) {
                case 'ArrowUp':
                    e.preventDefault();
                    currentSuggestionIndex = Math.max(-1, currentSuggestionIndex - 1);
                    updateActiveItem(items);
                    break;

                case 'ArrowDown':
                    e.preventDefault();
                    currentSuggestionIndex = Math.min(items.length - 1, currentSuggestionIndex + 1);
                    updateActiveItem(items);
                    break;

                case 'Enter':
                    e.preventDefault();
                    if (currentSuggestionIndex >= 0 && items.length > 0) {
                        const url = items[currentSuggestionIndex].dataset.url;
                        if (url) {
                            window.location.href = url;
                        }
                    } else {
                        this.closest('form').submit();
                    }
                    break;

                case 'Escape':
                    hideDropdown();
                    break;
            }
        });

        searchInput.addEventListener('focus', function () {
            if (this.value.trim().length >= 2 && suggestions.length > 0) {
                showDropdown();
            }
        });

        document.addEventListener('click', function (e) {
            if (! e.target.closest('.search-container')) {
                hideDropdown();
            }
        });

        function fetchSuggestions(query) {
            showLoading();

            fetch(`{{ route('search.suggestions') }}?q=${encodeURIComponent(query)}`)
                .then(function (response) {
                    return response.json();
                })
                .then(function (data) {
                    suggestions = data;
                    renderSuggestions(data);
                    currentSuggestionIndex = -1;

                    if (data.length > 0) {
                        showDropdown();
                    } else {
                        showNoResults();
                    }
                })
                .catch(hideDropdown);
        }

        function renderSuggestions(items) {
            dropdown.innerHTML = items.map(createSuggestionItem).join('');

            dropdown.querySelectorAll('.suggestion-item').forEach(function (item) {
                item.addEventListener('click', function () {
                    if (this.dataset.url) {
                        window.location.href = this.dataset.url;
                    }
                });
            });
        }

        function createSuggestionItem(item, index) {
            let iconHtml = '';
            let metaHtml = '';
            let priceHtml = '';

            switch (item.type) {
                case 'product':
                    iconHtml = item.image
                        ? `<img src="${safe(item.image)}" alt="" class="product-image">`
                        : icons.box;

                    if (item.sale_price) {
                        priceHtml = `
                            <div class="suggestion-price">
                                <span class="suggestion-old-price">${safe(item.price)}</span>
                                <span>${safe(item.sale_price)}</span>
                            </div>
                        `;
                    } else {
                        priceHtml = `<div class="suggestion-price">${safe(item.price)}</div>`;
                    }
                    metaHtml = '<p class="suggestion-meta">Product</p>';
                    break;

                case 'category':
                    iconHtml = icons.tag;
                    metaHtml = '<p class="suggestion-meta">Category</p>';
                    break;

                case 'suggestion':
                    iconHtml = icons.search;
                    metaHtml = '<p class="suggestion-meta">Popular search</p>';
                    break;
            }

            return `
                <div class="suggestion-item suggestion-type-${safe(item.type)}" data-url="${safe(item.url)}" data-index="${index}">
                    <div class="suggestion-icon">${iconHtml}</div>
                    <div class="suggestion-content">
                        <p class="suggestion-name">${safe(item.name)}</p>
                        ${metaHtml}
                    </div>
                    ${priceHtml}
                </div>
            `;
        }

        function updateActiveItem(items) {
            items.forEach(function (item) {
                item.classList.remove('active');
            });

            if (currentSuggestionIndex >= 0 && currentSuggestionIndex < items.length) {
                const activeItem = items[currentSuggestionIndex];
                activeItem.classList.add('active');

                const itemTop = activeItem.offsetTop;
                const itemHeight = activeItem.offsetHeight;

                if (itemTop < dropdown.scrollTop) {
                    dropdown.scrollTop = itemTop;
                } else if (itemTop + itemHeight > dropdown.scrollTop + dropdown.clientHeight) {
                    dropdown.scrollTop = itemTop + itemHeight - dropdown.clientHeight;
                }
            }
        }

        function showDropdown() {
            dropdown.style.display = 'block';
        }

        function hideDropdown() {
            dropdown.style.display = 'none';
            currentSuggestionIndex = -1;
        }

        function showLoading() {
            dropdown.innerHTML = '<div class="loading-spinner"><span class="sf-spinner"></span> Searching...</div>';
            showDropdown();
        }

        function showNoResults() {
            dropdown.innerHTML = '<div class="no-results">No suggestions found</div>';
            showDropdown();
        }
    });
</script>
