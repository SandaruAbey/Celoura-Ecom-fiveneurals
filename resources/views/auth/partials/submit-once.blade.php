{{-- Stops a double click from sending an account form twice. --}}
<script>
    document.querySelectorAll('.sf-auth-form').forEach(function (form) {
        form.addEventListener('submit', function () {
            form.querySelectorAll('button[type=submit]').forEach(function (button) {
                button.disabled = true;
            });
        });
    });
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('.sf-auth-form button[type=submit]').forEach(function (button) {
            button.disabled = false;
        });
    });
</script>
