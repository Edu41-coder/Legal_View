// Comportamiento comun a todas las paginas.
(function () {
    'use strict';

    // Mensajes que desaparecen solos.
    document.querySelectorAll('[data-autohide]').forEach(function (alert) {
        setTimeout(function () { alert.remove(); }, Number(alert.dataset.autohide) * 1000);
    });

    // Pide confirmacion antes de salir. Sin JavaScript, el boton Salir funciona igual.
    const form = document.getElementById('logout-form');
    const modal = document.getElementById('logout-modal');
    if (form && modal && window.bootstrap) {
        form.addEventListener('submit', function (event) {
            if (event.submitter && event.submitter.hasAttribute('data-logout-confirm')) return;
            event.preventDefault();
            bootstrap.Modal.getOrCreateInstance(modal).show();
        });
    }
})();
