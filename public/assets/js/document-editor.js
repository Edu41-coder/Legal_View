(function () {
    'use strict';

    // Si el editor no carga, queda el cuadro de texto normal (HTML).
    if (!window.tinymce) return;

    window.tinymce.init({
        selector: '[data-document-editor]',
        license_key: 'gpl',
        language: 'es',
        language_url: 'https://cdn.jsdelivr.net/npm/tinymce-i18n@26.11.2/langs8/es.js',
        plugins: 'lists link table searchreplace wordcount',
        toolbar: 'undo redo | blocks | bold italic underline strikethrough | bullist numlist blockquote | link table | removeformat searchreplace',
        menubar: false,
        promotion: false,
        branding: false,
        height: 520,
        convert_urls: false,
        // Solo formatos que el servidor conserva.
        formats: { underline: { inline: 'u' }, strikethrough: { inline: 's' } },
        table_default_styles: {},
        table_default_attributes: {},
        table_sizing_mode: 'responsive',
        invalid_styles: '*',
        paste_data_images: false
    });
})();
