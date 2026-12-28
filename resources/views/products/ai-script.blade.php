{{-- Optional helper, only on the page when AI_CHAT_URL is set. It stays out of sight unless the service answers. --}}
<script>
    (function () {
        const api = @json(rtrim($aiUrl, '/'));
        const el = (id) => document.getElementById(id);
        const name = el('productName');
        const description = el('productDescription');
        const category = el('productCategoryField');
        const generate = el('aiGenerate');
        let suggestion = {};

        fetch(`${api}/health`)
            .then((response) => response.json())
            .then((data) => {
                if (data.status !== 'ok') return;
                el('aiHint').hidden = false;
                generate.hidden = false;
                el('productImage').addEventListener('change', analyse);
            })
            .catch(() => {});

        function analyse(event) {
            const file = event.target.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = () => {
                el('aiLoading').hidden = false;
                el('aiSuggestions').hidden = true;

                fetch(`${api}/api/admin/analyze-product`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        image_base64: reader.result.split(',')[1],
                        partial_name: name.value.trim() || null,
                        category_id: category.value ? Number(category.value) : null,
                    }),
                })
                    .then((response) => response.json())
                    .then(showSuggestion)
                    .catch(() => {})
                    .finally(() => { el('aiLoading').hidden = true; });
            };
            reader.readAsDataURL(file);
        }

        const categoryName = (id) => [...category.options].find((option) => option.value === String(id))?.textContent;

        // Written as text, so nothing in a reply can run as code on this page.
        function showSuggestion(data) {
            suggestion = data;
            const list = el('aiSuggestionList');
            list.replaceChildren();

            [
                ['Name', data.name],
                ['Price', data.price],
                ['Sale price', data.discount_price],
                ['Category', categoryName(data.category_id)],
                ['Stock', data.available_qty],
                ['Description', data.description],
            ].forEach(([label, value]) => {
                if (!value) return;
                const term = document.createElement('dt');
                const detail = document.createElement('dd');
                term.textContent = label;
                detail.textContent = value;
                list.append(term, detail);
            });

            el('aiSuggestions').hidden = list.children.length === 0;
        }

        el('aiApply').addEventListener('click', () => {
            const number = (value) => parseFloat(value).toFixed(2);

            if (suggestion.name) name.value = suggestion.name;
            if (suggestion.description) description.value = suggestion.description;
            if (suggestion.price) el('productPrice').value = number(suggestion.price);
            if (suggestion.discount_price) el('productSale').value = number(suggestion.discount_price);
            if (categoryName(suggestion.category_id)) category.value = String(suggestion.category_id);
            if (suggestion.available_qty) el('productQuantity').value = parseInt(suggestion.available_qty, 10);

            el('productPrice').dispatchEvent(new Event('input'));
            el('aiSuggestions').hidden = true;
        });

        el('aiDismiss').addEventListener('click', () => { el('aiSuggestions').hidden = true; });

        generate.addEventListener('click', () => {
            const value = name.value.trim();
            if (!value) {
                name.focus();
                return;
            }

            generate.disabled = true;
            const chosen = category.value ? categoryName(category.value) : '';
            fetch(`${api}/api/admin/generate-description`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ name: value, context: chosen ? `product in category: ${chosen}` : 'product' }),
            })
                .then((response) => response.json())
                .then((data) => { if (data.description) description.value = data.description; })
                .catch(() => {})
                .finally(() => { generate.disabled = false; });
        });
    })();
</script>
