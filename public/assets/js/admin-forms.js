/* Behaviour shared by the admin forms. */
(function () {
    // <x-admin-image-field>: preview, size check, and the remove box.
    document.querySelectorAll('[data-ad-image]').forEach((input) => {
        const part = (suffix) => document.getElementById(input.id + suffix);
        const box = part('Preview');
        const image = part('Image');
        const empty = part('Empty');
        const tooLarge = part('TooLarge');
        const remove = part('Remove');
        const original = image.getAttribute('src');
        const limit = Number(input.dataset.maxMb) * 1024 * 1024;

        const show = (src) => {
            image.hidden = !src;
            empty.hidden = !!src;
            box.classList.toggle('is-empty', !src);
            if (src) image.src = src; else image.removeAttribute('src');
        };

        input.addEventListener('change', () => {
            const file = input.files[0];
            const large = !!file && file.size > limit;

            tooLarge.hidden = !large;
            tooLarge.classList.toggle('d-block', large);
            input.classList.toggle('is-invalid', large);

            if (large) {
                input.value = '';
                show(original);
                return;
            }
            if (remove) remove.checked = false;
            show(file ? URL.createObjectURL(file) : original);
        });

        if (remove) {
            remove.addEventListener('change', () => {
                if (remove.checked) input.value = '';
                show(remove.checked ? null : original);
            });
            if (remove.checked) show(null);
        }
    });

    // Edit forms: a bar that stays on screen while there are unsaved changes, and a warning before leaving.
    document.querySelectorAll('form[data-ad-unsaved]').forEach((form) => {
        const snapshot = () => {
            const parts = [];
            new FormData(form).forEach((value, key) => {
                if (key !== '_token') parts.push(key + '=' + (value instanceof File ? value.name + ':' + value.size : value));
            });
            return parts.sort().join('&');
        };
        // Taken once the page's own scripts have run, as some draw parts of the form (such as the option rows).
        let saved = null;
        let leaving = false;
        // A form shown again after a mistake still holds changes that are not saved.
        let dirty = form.dataset.adUnsaved === 'dirty';

        const bar = document.createElement('div');
        bar.className = 'adm-unsaved';
        bar.setAttribute('role', 'region');
        bar.setAttribute('aria-label', 'Unsaved changes');
        bar.hidden = true;
        const text = document.createElement('span');
        text.className = 'adm-unsaved-text';
        text.textContent = 'Unsaved changes';
        const discard = Object.assign(document.createElement('button'), { type: 'button', className: 'btn btn-secondary btn-sm', textContent: 'Discard' });
        const save = Object.assign(document.createElement('button'), { type: 'submit', className: 'btn btn-primary btn-sm', textContent: form.dataset.adSaveLabel || 'Save changes' });
        save.setAttribute('form', form.id);
        bar.append(text, discard, save);
        document.body.append(bar);

        const check = () => {
            if (saved === null) return;
            dirty = form.dataset.adUnsaved === 'dirty' || snapshot() !== saved;
            bar.hidden = !dirty;
            document.body.classList.toggle('adm-has-unsaved', dirty);
        };
        // Rows added by a script and Select2 (which only fires jQuery events) are caught too.
        form.addEventListener('input', check);
        form.addEventListener('change', check);
        form.addEventListener('click', () => setTimeout(check));
        if (window.jQuery) window.jQuery(form).on('change', check);

        discard.addEventListener('click', () => {
            leaving = true;
            window.location.reload();
        });
        form.addEventListener('submit', () => { leaving = true; });
        window.addEventListener('beforeunload', (event) => {
            if (dirty && !leaving) {
                event.preventDefault();
                event.returnValue = '';
            }
        });
        setTimeout(() => {
            saved = snapshot();
            check();
        });
    });

    // Lists: a number box that saves when it changes. Enter also works without this script.
    document.querySelectorAll('[data-ad-autosave]').forEach((input) => {
        const start = input.value;
        input.addEventListener('change', () => {
            if (input.value !== start && input.checkValidity()) input.form.submit();
        });
        input.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') input.value = start;
        });
    });
})();
