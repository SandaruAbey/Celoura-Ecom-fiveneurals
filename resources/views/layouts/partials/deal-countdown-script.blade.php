<script>
    // Deal countdowns: a deal disappears when its time runs out.
    (function () {
        const deals = Array.from(document.querySelectorAll('[data-deal-ends]'));
        const pad = function (value) {
            return String(value).padStart(2, '0');
        };
        const tick = function () {
            deals.forEach(function (deal) {
                const remaining = new Date(deal.dataset.dealEnds).getTime() - Date.now();
                if (remaining <= 0) {
                    deal.remove();
                    return;
                }
                const seconds = Math.floor(remaining / 1000);
                deal.querySelector('[data-unit=days]').textContent = pad(Math.floor(seconds / 86400));
                deal.querySelector('[data-unit=hours]').textContent = pad(Math.floor(seconds % 86400 / 3600));
                deal.querySelector('[data-unit=mins]').textContent = pad(Math.floor(seconds % 3600 / 60));
                deal.querySelector('[data-unit=secs]').textContent = pad(seconds % 60);
            });
            const section = document.getElementById('sfDealsSection');
            if (section && ! section.querySelector('[data-deal-ends]')) {
                section.remove();
            }
        };
        if (deals.length) {
            tick();
            setInterval(tick, 1000);
        }
    })();
</script>
