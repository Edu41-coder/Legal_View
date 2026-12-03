// Imprimir documentos sin salir de la pagina. Si el navegador no puede (p. ej. en
// un movil), el enlace abre el documento en otra pestana y se imprime desde ella.
(function () {
    'use strict';

    let busy = false;

    function printFrame() {
        document.querySelectorAll('.print-frame').forEach(function (old) { old.remove(); });
        const frame = document.createElement('iframe');
        frame.className = 'print-frame';
        frame.title = 'Impresión';
        return frame;
    }
    function run(frame) {
        frame.contentWindow.focus();
        frame.contentWindow.print();
    }
    async function printPdf(url) {
        const response = await fetch(url);
        const type = response.headers.get('Content-Type') || '';
        if (!response.ok || !type.startsWith('application/pdf')) throw new Error('Respuesta no valida');
        const address = URL.createObjectURL(new Blob([await response.blob()], { type: 'application/pdf' }));
        const frame = printFrame();
        await new Promise(function (resolve) {
            frame.addEventListener('load', resolve, { once: true });
            frame.src = address;
            document.body.append(frame);
        });
        run(frame);
    }
    async function printImage(url) {
        const frame = printFrame();
        document.body.append(frame);
        const image = frame.contentDocument.createElement('img');
        image.style.maxWidth = '100%';
        image.src = url;
        await image.decode();
        frame.contentDocument.body.append(image);
        run(frame);
    }

    document.addEventListener('click', async function (event) {
        const link = event.target.closest('[data-print]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey) return;
        const image = link.dataset.print === 'image';
        if (!image && !navigator.pdfViewerEnabled) return;
        event.preventDefault();
        if (busy) return;
        busy = true;
        link.classList.add('disabled');
        try {
            await (image ? printImage : printPdf)(link.href);
        } catch (error) {
            window.open(link.href, '_blank') || window.location.assign(link.href);
        } finally {
            busy = false;
            link.classList.remove('disabled');
        }
    });
})();
