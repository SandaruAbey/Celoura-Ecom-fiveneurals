@props(['disabled' => false])

@if ($attributes->get('type') === 'password')
    {{-- Password fields get a show or hide button. --}}
    <div class="input-group adm-password">
        <input @disabled($disabled) {{ $attributes->merge(['class' => 'form-control']) }}>
        <button class="btn btn-outline-secondary adm-password-toggle" type="button" aria-label="Show password" aria-pressed="false" @disabled($disabled)>
            <i class="bx bx-show" aria-hidden="true"></i>
        </button>
    </div>

    @once
        <script>
            document.addEventListener('click', function (event) {
                const button = event.target.closest('.adm-password-toggle');
                if (! button) {
                    return;
                }
                const input = button.parentElement.querySelector('input');
                const showing = input.type === 'text';
                input.type = showing ? 'password' : 'text';
                button.setAttribute('aria-pressed', String(! showing));
                button.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
                const icon = button.querySelector('i');
                icon.classList.toggle('bx-show', showing);
                icon.classList.toggle('bx-hide', ! showing);
            });
        </script>
    @endonce
@else
    <input @disabled($disabled) {{ $attributes->merge(['class' => 'form-control']) }}>
@endif
