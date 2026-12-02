// Cambio de pagina y de tamano de pagina sin recargar (requiere datatable.js).
(function () {
    'use strict';

    document.querySelectorAll('[data-datatable]').forEach((table) => {
        const form = table.querySelector('[data-datatable-form]');

        table.addEventListener('click', (event) => {
            const link = event.target.closest('.pagination a');
            if (!link || event.ctrlKey || event.metaKey || event.shiftKey) return;
            event.preventDefault();
            window.LegalViewTable.load(table, link.href);
        });
        form.elements.per_page.addEventListener('change', () => {
            window.LegalViewTable.load(table, window.LegalViewTable.formUrl(form));
        });
    });
})();
