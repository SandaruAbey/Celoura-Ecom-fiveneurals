{{-- Optional helper, only on the page when AI_CHAT_URL is set. It stays out of sight unless the service answers. --}}
<script>
    (function () {
        const api = @json(rtrim($aiUrl, '/'));
        const el = (id) => document.getElementById(id);
        const name = el('categoryName');
        const slug = el('categorySlug');
        const description = el('categoryDescription');
        const generate = el('aiGenerate');
        let suggestion = {};

        fetch(`${api}/health`)
            .then((response) => response.json())
            .then((data) => {
                if (data.status !== 'ok') return;
                el('aiHint').hidden = false;
                generate.hidden = false;
                el('categoryIcon').addEventListener('change', analyse);
            })
            .catch(() => {});

        function analyse(event) {
            const file = event.target.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = () => {
                el('aiLoading').hidden = false;
                el('aiSuggestions').hidden = true;

                fetch(`${api}/api/admin/analyze-category`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ image_base64: reader.result.split(',')[1], partial_name: name.value.trim() || null }),
                })
                    .then((response) => response.json())
                    .then(showSuggestion)
                    .catch(() => {})
                    .finally(() => { el('aiLoading').hidden = true; });
            };
            reader.readAsDataURL(file);
        }

        // Written as text, so nothing in a reply can run as code on this page.
        function showSuggestion(data) {
            suggestion = data;
            const list = el('aiSuggestionList');
            list.replaceChildren();

            [['Name', data.name], ['Web address', data.slug], ['Description', data.description]].forEach(([label, value]) => {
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
            if (suggestion.name) {
                name.value = suggestion.name;
                name.dispatchEvent(new Event('input'));
            }
            if (suggestion.slug) {
                slug.value = suggestion.slug;
                slug.dispatchEvent(new Event('input'));
            }
            if (suggestion.description) description.value = suggestion.description;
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
            fetch(`${api}/api/admin/generate-description`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ name: value, context: 'category' }),
            })
                .then((response) => response.json())
                .then((data) => { if (data.description) description.value = data.description; })
                .catch(() => {})
                .finally(() => { generate.disabled = false; });
        });
    })();
</script>
