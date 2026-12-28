<script>
    (function () {
        // State and postcode follow the chosen country.
        const postcodeRequired = @json(config('shop.postcode_required'));
        const country = document.getElementById('country');
        const stateSelect = document.getElementById('stateSelect');
        const stateText = document.getElementById('stateText');
        const zip = document.getElementById('zip');
        const applyCountry = function () {
            const australia = country.value === 'AU';
            stateSelect.hidden = ! australia;
            stateSelect.disabled = ! australia;
            stateText.hidden = australia;
            stateText.disabled = australia;
            document.querySelector('label[for=stateSelect]').hidden = ! australia;
            document.querySelector('label[for=stateText]').hidden = australia;
            const needed = postcodeRequired.includes(country.value);
            zip.required = needed;
            zip.placeholder = needed ? 'Postcode *' : 'Postcode (if you have one)';
        };
        country.addEventListener('change', applyCountry);
        applyCountry();
    })();
</script>
