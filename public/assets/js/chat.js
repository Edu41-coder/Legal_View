(function () {
    'use strict';

    const form = document.querySelector('[data-chat-form]');
    if (!form) return;
    const list = document.querySelector('[data-chat-messages]');
    const threads = document.querySelector('[data-chat-threads]');
    const errorBox = document.querySelector('[data-chat-error]');
    const remaining = document.querySelector('[data-chat-remaining]');
    const input = form.elements.message;
    const button = form.querySelector('button');
    let busy = false;

    function add(role, text) {
        const node = document.createElement('div');
        node.className = 'chat-message chat-' + role;
        node.textContent = text;
        list.append(node);
        list.scrollTop = list.scrollHeight;
        return node;
    }

    function showError(text) {
        errorBox.textContent = text;
        errorBox.classList.toggle('d-none', text === '');
    }

    function showThread(data) {
        history.replaceState(null, '', data.url);
        form.elements.thread_id.value = data.thread_id;
        const link = document.createElement('a');
        link.className = 'list-group-item list-group-item-action text-truncate active';
        link.href = data.url;
        link.textContent = data.title;
        threads.prepend(link);
    }

    async function send() {
        const text = input.value.trim();
        if (busy || text === '') return;

        busy = true;
        button.disabled = true;
        showError('');
        const body = new FormData(form);
        document.querySelector('[data-chat-empty]')?.remove();
        const question = add('user', text);
        const waiting = add('assistant', 'Buscando y pensando… puede tardar un minuto.');
        input.value = '';

        try {
            const response = await fetch(form.action, { method: 'POST', body });
            if (response.redirected) {
                throw new Error('Tu sesión ha terminado. Recarga la página y entra de nuevo.');
            }
            const isJson = (response.headers.get('Content-Type') || '').includes('json');
            if (!isJson) throw new Error('No se pudo enviar. Recarga la página e inténtalo de nuevo.');
            const data = await response.json();
            if (!response.ok) throw new Error(data.error);

            waiting.innerHTML = data.html; // HTML ya saneado en el servidor
            waiting.dataset.messageId = data.message_id;
            addActions(waiting);
            waiting.scrollIntoView({ block: 'nearest' });
            remaining.textContent = data.remaining;
            if (form.elements.thread_id.value === '') showThread(data);
        } catch (error) {
            waiting.remove();
            question.remove();
            if (input.value === '') input.value = text;
            showError(error instanceof TypeError ? 'No hay conexión con el servidor.' : error.message);
        } finally {
            busy = false;
            button.disabled = false;
            input.focus();
        }
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        send();
    });
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            send();
        }
    });
    function makeButton(text, label, onClick) {
        const node = document.createElement('button');
        node.type = 'button';
        node.className = 'btn btn-sm btn-outline-secondary chat-action';
        node.textContent = text;
        node.title = label;
        node.setAttribute('aria-label', label);
        node.addEventListener('click', () => onClick(node));
        return node;
    }

    // Envia un formulario normal: el servidor lleva al documento creado.
    function post(url, field, value) {
        const target = document.createElement('form');
        target.method = 'post';
        target.action = url;
        for (const [name, content] of [['_csrf', form.elements._csrf.value], [field, value]]) {
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = name;
            hidden.value = content;
            target.append(hidden);
        }
        document.body.append(target);
        target.submit();
    }

    async function saveFavorite(node, link) {
        node.disabled = true;
        showError('');
        try {
            const body = new FormData();
            body.append('_csrf', form.elements._csrf.value);
            body.append('url', link.href);
            body.append('title', link.textContent);
            const response = await fetch(form.dataset.favoriteUrl, { method: 'POST', body });
            const isJson = (response.headers.get('Content-Type') || '').includes('json');
            if (!isJson) throw new Error('Recarga la página e inténtalo de nuevo.');
            const data = await response.json();
            if (!response.ok) throw new Error(data.error);
            node.textContent = 'Guardado';
        } catch (error) {
            node.disabled = false;
            showError(error instanceof TypeError ? 'No hay conexión con el servidor.' : error.message);
        }
    }

    function addActions(message) {
        message.querySelectorAll('a[href^="http"]').forEach((link) => {
            link.after(
                makeButton('Favorito', 'Guardar en favoritos', (node) => saveFavorite(node, link)),
                makeButton('A documento', 'Convertir la página en documento', (node) => {
                    node.disabled = true;
                    node.textContent = 'Convirtiendo…';
                    post(form.dataset.importUrl, 'url', link.href);
                })
            );
        });
        const save = makeButton('Guardar respuesta como documento', 'Guardar respuesta como documento', (node) => {
            node.disabled = true;
            post(form.dataset.saveUrl, 'message_id', message.dataset.messageId);
        });
        save.classList.add('d-block', 'mt-2');
        message.append(save);
    }

    list.querySelectorAll('.chat-assistant').forEach(addActions);
    // Al volver atras, el navegador conservaria los botones desactivados.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) window.location.reload();
    });
    list.scrollTop = list.scrollHeight;
})();
