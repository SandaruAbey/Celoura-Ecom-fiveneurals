<script>
    // Cart buttons update without leaving the page, so a shopper keeps their place in a long list.
    // Without JavaScript, or if this fails, the same forms still work as normal page loads.
    (function () {
        const showToast = function (message, ok) {
            const container = document.getElementById('toast-container');
            if (! container) {
                return;
            }
            const toast = document.createElement('div');
            toast.className = 'toast fade show';
            toast.setAttribute('role', 'alert');
            toast.innerHTML = '<div class="toast-header sf-toast-head"><strong class="me-auto"></strong>'
                + '<button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button></div>'
                + '<div class="toast-body"></div>';
            toast.querySelector('.toast-header').classList.add(ok ? 'is-success' : 'is-danger');
            toast.querySelector('strong').textContent = ok ? 'Success' : 'Error';
            toast.querySelector('.toast-body').textContent = message;
            container.appendChild(toast);
            new bootstrap.Toast(toast, { delay: 4000 }).show();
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
