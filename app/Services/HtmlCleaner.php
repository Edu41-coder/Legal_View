<?php

declare(strict_types=1);

namespace App\Services;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerAction;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/** Deja solo texto con formato: sin scripts, estilos, imagenes ni formularios. */
final class HtmlCleaner
{
    public const MAX_BYTES = 2_000_000;

    private const ALLOWED = [
        'p', 'div', 'br', 'hr', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup',
        'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'table', 'thead', 'tbody', 'tfoot', 'tr',
    ];
    private const DROPPED = [
        'script', 'style', 'noscript', 'template', 'head', 'title', 'iframe', 'object', 'embed', 'svg', 'math',
        'form', 'button', 'select', 'textarea', 'input', 'img', 'picture', 'video', 'audio', 'canvas', 'nav',
    ];

    public static function clean(string $html): string
    {
        if (strlen($html) > self::MAX_BYTES) {
            throw new DocumentException('El documento es demasiado grande (máximo 2 MB de texto).');
        }
        if (!mb_check_encoding($html, 'UTF-8')) {
            throw new DocumentException('El texto contiene caracteres no válidos.');
        }

        $config = (new HtmlSanitizerConfig())
            ->defaultAction(HtmlSanitizerAction::Block)
            ->withMaxInputLength(self::MAX_BYTES)
            ->allowLinkSchemes(['http', 'https', 'mailto'])
            ->allowElement('a', ['href'])
            ->allowElement('td', ['colspan', 'rowspan'])
            ->allowElement('th', ['colspan', 'rowspan'])
            ->forceAttribute('a', 'rel', 'noopener noreferrer')
            ->forceAttribute('a', 'target', '_blank');
        foreach (self::ALLOWED as $element) {
            $config = $config->allowElement($element);
        }
        foreach (self::DROPPED as $element) {
            $config = $config->dropElement($element);
        }

        return trim((new HtmlSanitizer($config))->sanitize($html));
    }
}
