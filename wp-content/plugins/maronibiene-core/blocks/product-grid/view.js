document.querySelectorAll('.kg-catalogue').forEach(function (catalogue) {
    const links = Array.from(catalogue.querySelectorAll('[data-kg-filter]'));
    function applyFilter(filter) {
        if (!['alles', 'einzelglaeser', 'sets'].includes(filter)) filter = 'alles';
        links.forEach(function (link) {
            if (link.dataset.kgFilter === filter) link.setAttribute('aria-current', 'true');
            else link.removeAttribute('aria-current');
        });
        let count = 0;
        catalogue.querySelectorAll('[data-kg-group]').forEach(function (card) {
            card.hidden = filter !== 'alles' && card.dataset.kgGroup !== filter;
            if (!card.hidden) count++;
        });
        catalogue.querySelector('[role="status"]').textContent = count + ' Produkte angezeigt.';
    }
    links.forEach(function (link) {
        link.addEventListener('click', function (event) {
            if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            history.pushState(null, '', link.href);
            applyFilter(link.dataset.kgFilter);
        });
    });
    window.addEventListener('popstate', function () {
        applyFilter(new URL(location.href).searchParams.get('honig') || 'alles');
    });
});
