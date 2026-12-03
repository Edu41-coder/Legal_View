<?php

declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    /** @param array<string, mixed> $data */
    protected function view(string $view, array $data = [], int $status = 200): Response
    {
        return new Response(View::render($view, $data), $status);
    }

    protected function searchTerm(Request $request): string
    {
        return mb_substr(mb_scrub(trim($request->query('q')), 'UTF-8'), 0, 100);
    }

    /** @return array{int, int, int} Pagina actual, total de paginas y desplazamiento. */
    protected function paginate(Request $request, int $total, int $perPage): array
    {
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) $request->query('page', '1')), $pages);

        return [$page, $pages, ($page - 1) * $perPage];
    }

    protected function attachment(string $content, string $type, string $fileName): Response
    {
        return new Response($content, 200, [
            'Content-Type' => $type,
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }

    /** @param string $disposition attachment (descargar) o inline (abrir en el navegador) */
    protected function file(string $file, string $type, string $fileName, string $disposition = 'attachment'): Response
    {
        return new Response('', 200, [
            'Content-Type' => $type,
            'Content-Disposition' => $disposition . '; filename="' . $fileName . '"',
        ], $file);
    }

    protected function redirect(string $path): Response
    {
        return Response::redirect($path);
    }
}
