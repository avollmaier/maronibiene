(() => {
    const data = document.querySelector('#mb-data');
    if (!data) return;
    const button = document.querySelector('#mb-update');
    const status = document.querySelector('#mb-status');
    const live = document.querySelector('#mb-auto');
    const builder = document.querySelector('#mb-builder');
    const toggle = document.querySelector('#mb-builder-toggle');
    const form = builder.querySelector('form');
    const link = form.querySelector('[readonly]');
    const feedback = form.querySelector('[role=status]');
    toggle.addEventListener('click', () => {
        builder.hidden = !builder.hidden;
        toggle.setAttribute('aria-expanded', String(!builder.hidden));
    });
    function buildLink() {
        feedback.textContent = '';
        link.value = '';
        if (!form.checkValidity()) return;
        const url = new URL(form.querySelector('select').value);
        for (const [key, value] of new FormData(form)) {
            if (value) url.searchParams.set(key, value.toLowerCase());
        }
        link.value = url.href;
    }
    form.addEventListener('input', buildLink);
    form.addEventListener('submit', async event => {
        event.preventDefault();
        buildLink();
        if (!link.value) return;
        try {
            await navigator.clipboard.writeText(link.value);
            feedback.textContent = 'Link kopiert.';
        } catch {
            link.select();
            feedback.textContent = 'Bitte den markierten Link manuell kopieren.';
        }
    });
    const search = new URLSearchParams(location.search);
    const params = new URLSearchParams({ action: 'mb_visits', _ajax_nonce: data.dataset.nonce });
    for (const key of ['days', 'segment', 'source', 'pg']) {
        if (search.has(key)) params.set(key, search.get(key));
    }

    async function refresh() {
        if (button.disabled || document.hidden) return;
        button.disabled = true;
        try {
            const response = await fetch(window.ajaxurl, {
                method: 'POST', credentials: 'same-origin', body: params, cache: 'no-store'
            });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error();
            const expanded = new Set([...data.querySelectorAll('details[open]')].map(row => row.dataset.visit));
            const focused = document.activeElement?.closest('details')?.dataset.visit;
            const scroll = [...data.querySelectorAll('.mb-sources')].map(table => [table.scrollLeft, table.scrollTop]);
            data.innerHTML = result.data.html;
            for (const row of data.querySelectorAll('details')) {
                row.open = expanded.has(row.dataset.visit);
                if (row.dataset.visit === focused) row.querySelector('summary').focus({ preventScroll: true });
            }
            data.querySelectorAll('.mb-sources').forEach((table, i) => {
                if (scroll[i]) table.scrollTo(...scroll[i]);
            });
            status.textContent = 'Stand ' + result.data.time;
        } catch {
            status.textContent = 'Aktualisierung fehlgeschlagen. Bitte die Seite neu laden.';
        } finally {
            button.disabled = false;
        }
    }
    button.addEventListener('click', refresh);
    setInterval(() => {
        if (live.checked && !data.contains(document.activeElement?.closest('a'))) refresh();
    }, 15000);
})();
