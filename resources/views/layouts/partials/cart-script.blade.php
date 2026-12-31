<script>
    // Cart buttons update without leaving the page, so a shopper keeps their place in a long list.
    // Without JavaScript, or if this fails, the same forms still work as normal page loads.
    (function () {
        const showToast = function (message, ok) {
            const container = document.getElementById('toast-container');
            if (! container) {
                return;
            }
            const template = document.getElementById(ok ? 'cart-toast-success' : 'cart-toast-danger');
            const toast = template.content.firstElementChild.cloneNode(true);
            toast.querySelector('.adm-toast-text').textContent = message;
            container.appendChild(toast);
            new bootstrap.Toast(toast).show();
            toast.addEventListener('hidden.bs.toast', function () {
                toast.remove();
            });
        };

        const applyState = function (state) {
            document.querySelectorAll('[data-cart-badge]').forEach(function (badge) {
                badge.textContent = state.count;
                badge.hidden = state.count < 1;
            });
            const panel = document.getElementById('sfMiniCart');
            if (panel && typeof state.panel === 'string') {
                panel.innerHTML = state.panel;
            }
        };

        window.sfCart = { showToast: showToast, applyState: applyState };

        document.addEventListener('submit', function (event) {
            const form = event.target.closest('[data-cart-action]');
            if (! form || event.defaultPrevented) {
                return;
            }
            // "Buy Now" submits normally so the server adds the item and redirects straight to checkout.
            if (event.submitter && event.submitter.name === 'buy_now') {
                return;
            }
            event.preventDefault();
            const button = form.querySelector('[type=submit]') || document.querySelector('[form="' + form.id + '"]');
            if (button) {
                button.disabled = true;
            }
            fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(form),
            }).then(function (response) {
                // An expired page or server error: let the normal page load deal with it.
                if (response.status !== 200 && response.status !== 422) {
                    throw new Error('Unexpected response');
                }
                return response.json();
            }).then(function (data) {
                if (document.body.dataset.cartPage !== undefined) {
                    window.location.reload();
                    return;
                }
                if (typeof data.count === 'number') {
                    applyState(data);
                }
                showToast(data.message, data.success === true);
                if (button && button.isConnected) {
                    button.disabled = false;
                }
            }).catch(function () {
                form.submit();
            });
        });
    })();
</script>
