// Explorador de «Mis documentos»: seleccion, mover, borrar, arrastrar y subir archivos.
(function () {
    'use strict';

    const explorer = document.getElementById('explorer');
    const uploadForm = document.getElementById('upload-form');
    const status = document.getElementById('upload-status');
    const rows = Array.from(explorer.querySelectorAll('[data-item]'));
    const box = function (row) { return row.querySelector('input[type=checkbox]'); };
    const modal = function (id) { return bootstrap.Modal.getOrCreateInstance(document.getElementById(id)); };
    const selected = function () { return rows.filter(function (row) { return box(row).checked; }); };

    // --- Seleccion
    const all = document.getElementById('select-all');
    function refresh() {
        const n = selected().length;
        rows.forEach(function (row) { row.classList.toggle('selected', box(row).checked); });
        all.checked = n > 0 && n === rows.length;
        all.indeterminate = n > 0 && n < rows.length;
        document.getElementById('selected-count').textContent = n === 0 ? 'Nada seleccionado' : 'Seleccionados: ' + n;
        explorer.querySelectorAll('[data-selection]').forEach(function (button) { button.disabled = n === 0; });
    }
    explorer.addEventListener('change', function (event) {
        if (event.target === all) rows.forEach(function (row) { box(row).checked = all.checked; });
        refresh();
    });
    refresh(); // el navegador puede recordar casillas marcadas

    // --- Ventanas
    function openWith(id, items) {
        const form = document.querySelector('#' + id + ' form');
        form.elements.items.value = items.map(function (row) { return row.dataset.item; }).join(',');
        form.querySelector('[data-summary]').textContent =
            items.length === 1 ? '«' + items[0].dataset.name + '»' : items.length + ' elementos seleccionados';
        modal(id).show();
    }
    explorer.addEventListener('click', function (event) {
        const button = event.target.closest('[data-action]');
        if (!button) return;
        const row = button.closest('[data-item]');
        const items = row ? [row] : selected();
        if (button.dataset.action === 'rename') {
            const form = document.querySelector('#folder-modal form');
            form.action = button.dataset.url;
            form.elements.name.value = row.dataset.name;
            document.getElementById('folder-modal-title').textContent = 'Cambiar nombre';
            modal('folder-modal').show();
        } else {
            openWith(button.dataset.action + '-modal', items);
        }
    });
    const folderModal = document.getElementById('folder-modal');
    folderModal.addEventListener('shown.bs.modal', function () { document.getElementById('folder-name').select(); });
    folderModal.addEventListener('hidden.bs.modal', function () {
        const form = folderModal.querySelector('form');
        form.action = form.dataset.createUrl;
        form.reset();
        document.getElementById('folder-modal-title').textContent = 'Nueva carpeta';
    });

    // --- Clic derecho: menu de la fila
    rows.forEach(function (row) {
        row.addEventListener('contextmenu', function (event) {
            event.preventDefault();
            bootstrap.Dropdown.getOrCreateInstance(row.querySelector('[data-bs-toggle=dropdown]')).show();
        });
    });

    // --- Subir archivos, de uno en uno
    let uploading = false;
    function showSuccess(saved, folder) {
        status.className = 'alert alert-success';
        status.textContent = (saved === 1 ? 'Archivo subido a «' : saved + ' archivos subidos a «') + folder.name + '». ';
        if (folder.id !== explorer.dataset.folder) {
            const link = document.createElement('a');
            link.href = folder.url;
            link.textContent = 'Abrir esa carpeta';
            status.append(link);
        }
    }
    // Aviso de la subida anterior, que recargo la pagina.
    const previous = sessionStorage.getItem('uploaded');
    if (previous) {
        sessionStorage.removeItem('uploaded');
        const done = JSON.parse(previous);
        showSuccess(done.saved, done.folder);
        setTimeout(function () {
            if (status.classList.contains('alert-success')) status.className = 'alert d-none';
        }, 5000);
    }
    window.addEventListener('beforeunload', function (event) {
        if (uploading) event.preventDefault();
    });
    function folderInfo(id) {
        const link = explorer.querySelector('.folder-link[data-drop="' + id + '"]');
        return { id: id, name: link.textContent.trim(), url: link.href };
    }
    async function upload(files, folder, problems) {
        if (uploading) return;
        uploading = true;
        const errors = problems || [];
        let saved = 0;
        status.className = 'alert alert-info';
        for (let i = 0; i < files.length; i++) {
            const file = files[i];
            status.textContent = 'Subiendo ' + (i + 1) + ' de ' + files.length + ': ' + file.name;
            if (file.size > Number(explorer.dataset.maxBytes)) {
                errors.push('«' + file.name + '»: pesa demasiado (máximo ' + explorer.dataset.maxBytes / 1048576 + ' MB).');
                continue;
            }
            const data = new FormData();
            data.append('_csrf', uploadForm.elements._csrf.value);
            data.append('folder', folder);
            data.append('json', '1');
            data.append('files[]', file);
            try {
                const response = await fetch(uploadForm.action, { method: 'POST', body: data });
                if (!response.ok) throw new Error();
                const result = await response.json();
                saved += result.saved;
                errors.push.apply(errors, result.errors);
            } catch (error) {
                errors.push('«' + file.name + '»: no se pudo subir. Recarga la página e inténtalo de nuevo.');
            }
        }
        uploading = false;
        const info = folderInfo(folder);
        if (errors.length === 0) {
            sessionStorage.setItem('uploaded', JSON.stringify({ saved: saved, folder: info }));
            window.location.reload();
            return;
        }
        // Se queda en pantalla para poder leer los errores.
        status.className = 'alert alert-danger';
        status.textContent = '';
        errors.forEach(function (message) {
            const line = document.createElement('div');
            line.textContent = message;
            status.append(line);
        });
        if (saved > 0) {
            const link = document.createElement('a');
            link.href = window.location.href;
            link.textContent = 'Los demás se han subido a «' + info.name + '». Actualizar la lista';
            status.append(link);
        }
        status.scrollIntoView({ block: 'nearest' });
    }
    const input = uploadForm.querySelector('input[type=file]');
    document.getElementById('upload-button').addEventListener('click', function () { input.click(); });
    input.addEventListener('change', function () {
        const files = Array.from(input.files);
        input.value = '';
        if (files.length > 0) upload(files, explorer.dataset.folder);
    });

    // --- Arrastrar: mover elementos o subir archivos del ordenador
    let dragged = [];
    let over = null;
    function mark(element) {
        if (over === element) return;
        if (over) over.classList.remove('drop-over');
        over = element;
        if (over) over.classList.add('drop-over');
    }
    rows.forEach(function (row) {
        row.addEventListener('dragstart', function (event) {
            dragged = box(row).checked ? selected() : [row];
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', row.dataset.name);
        });
        row.addEventListener('dragend', function () { dragged = []; mark(null); });
    });
    function hasFiles(event) { return Array.from(event.dataTransfer.types).includes('Files'); }
    function target(event) {
        // En Firefox puede ser un texto, que no tiene closest.
        const node = event.target.nodeType === Node.ELEMENT_NODE ? event.target : event.target.parentElement;
        const element = node ? node.closest('[data-drop]') : null;
        if (element && dragged.includes(element)) return null;
        return element || (dragged.length === 0 ? main : null);
    }
    const main = explorer.querySelector('.explorer-main');
    const hint = document.createElement('div');
    hint.className = 'drop-hint d-none';
    document.body.append(hint);
    function folderOf(element) { return element === main ? explorer.dataset.folder : element.dataset.drop; }
    function show(element) {
        mark(element);
        hint.classList.toggle('d-none', !element);
        if (element) {
            hint.textContent = (dragged.length > 0 ? 'Mover a «' : 'Suelta para subir a «')
                + folderInfo(folderOf(element)).name + '»';
        }
    }
    // Vale toda la pagina: asi el navegador no abre el archivo si se suelta fuera del recuadro.
    // Sin el primer aviso (dragenter), algunos navegadores no aceptan el archivo.
    ['dragenter', 'dragover'].forEach(function (type) {
        document.addEventListener(type, function (event) {
            if (dragged.length === 0 && !hasFiles(event)) return;
            const element = uploading ? null : target(event);
            show(element);
            if (element) {
                event.preventDefault();
                event.dataTransfer.dropEffect = dragged.length > 0 ? 'move' : 'copy';
            } else if (hasFiles(event)) {
                event.preventDefault();
                event.dataTransfer.dropEffect = 'none';
            }
        });
    });
    document.addEventListener('dragleave', function (event) {
        if (!event.relatedTarget) show(null);
    });
    document.addEventListener('dragend', function () { show(null); });
    document.addEventListener('drop', function (event) {
        if (dragged.length === 0 && !hasFiles(event)) return;
        event.preventDefault();
        const element = uploading ? null : target(event);
        show(null);
        if (!element) return;
        const folder = folderOf(element);
        if (dragged.length > 0) {
            const form = document.querySelector('#move-modal form');
            form.elements.items.value = dragged.map(function (row) { return row.dataset.item; }).join(',');
            form.elements.target.value = folder;
            form.submit();
            return;
        }
        const files = [];
        const problems = [];
        Array.from(event.dataTransfer.items).forEach(function (item) {
            const entry = item.webkitGetAsEntry ? item.webkitGetAsEntry() : null;
            const file = item.getAsFile();
            if (entry && entry.isDirectory) {
                problems.push('«' + entry.name + '» es una carpeta. Créala aquí y arrastra dentro sus archivos.');
            } else if (file) {
                files.push(file);
            }
        });
        if (files.length + problems.length === 0) {
            problems.push('El navegador no ha podido leer el archivo. Usa el botón «Subir archivos».');
        }
        upload(files, folder, problems);
    });
})();
