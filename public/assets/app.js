// Updates the order list while filters change. Without JavaScript the Filter button still works.
const form = document.querySelector('#order-filters');

if (form) {
    const results = document.querySelector('#results');
    let timer;
    let latest = 0;

    form.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(async () => {
            const request = ++latest;
            const query = new URLSearchParams(new FormData(form)).toString();
            results.setAttribute('aria-busy', 'true');
            try {
                const response = await fetch('orders.php?' + query, { headers: { 'X-Requested-With': 'fetch' } });
                if (!response.ok || response.redirected) {
                    form.submit();
                    return;
                }
                const html = await response.text();
                if (request === latest) {
                    results.innerHTML = html; // HTML is produced and escaped by our own server
                    history.replaceState(null, '', 'orders.php?' + query);
                }
            } catch {
                results.textContent = 'Could not load orders. Press Filter to try again.';
            } finally {
                results.removeAttribute('aria-busy');
            }
        }, 300);
    });
}

// Print button on the profit report.
document.querySelector('#print')?.addEventListener('click', () => window.print());
