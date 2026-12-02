// Busqueda y orden sin recargar. Sin JavaScript, la tabla funciona igual con enlaces normales.
(function () {
    'use strict';

    let pending = null;

    async function load(table, url) {
        if (pending) pending.abort();
        const controller = pending = new AbortController();
        try {
            const response = await fetch(url, { signal: controller.signal });
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const results = page.querySelector('[data-datatable-results]');
            if (!response.ok || !results) {
                window.location.href = url; // p. ej. sesion caducada
                return;
            }
            table.querySelector('[data-datatable-results]').innerHTML = results.innerHTML;
            history.replaceState(null, '', url);
        } catch (error) {
            if (error.name !== 'AbortError') window.location.href = url;
        }
    }

    function formUrl(form) {
        return form.action + '?' + new URLSearchParams(new FormData(form));
    }

    window.LegalViewTable = { load, formUrl };

    document.querySelectorAll('[data-datatable]').forEach((table) => {
        const form = table.querySelector('[data-datatable-form]');
        let timer;

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            clearTimeout(timer);
            load(table, formUrl(form));
        });
        form.elements.q.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => load(table, formUrl(form)), 300);
        });
        table.addEventListener('click', (event) => {
            const link = event.target.closest('a[data-sort]');
            if (!link || event.ctrlKey || event.metaKey || event.shiftKey) return;
            event.preventDefault();
            clearTimeout(timer);
            form.elements.sort.value = link.dataset.sort;
            form.elements.dir.value = link.dataset.dir;
            load(table, formUrl(form));
        });
    });
})();
