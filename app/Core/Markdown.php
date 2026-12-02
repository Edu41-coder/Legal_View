<?php

declare(strict_types=1);

namespace App\Core;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\Autolink\AutolinkExtension;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\ExternalLink\ExternalLinkExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;

final class Markdown
{
    /** Convierte Markdown no fiable en HTML seguro: sin HTML, scripts ni imagenes. */
    public static function toHtml(string $markdown): string
    {
        $environment = new Environment([
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 50,
            'external_link' => ['open_in_new_window' => true, 'noopener' => 'all', 'noreferrer' => 'all'],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new AutolinkExtension());
        $environment->addExtension(new TableExtension());
        $environment->addExtension(new ExternalLinkExtension());
        $html = (string) (new MarkdownConverter($environment))->convert($markdown);

        return preg_replace('/<img\b[^>]*>/i', '', $html) ?? '';
    }
}
