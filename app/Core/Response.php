<?php

declare(strict_types=1);

namespace App\Core;

final class Response
{
    /** @param array<string, string> $headers */
    public function __construct(
        public readonly string $body = '',
        public readonly int $status = 200,
        public readonly array $headers = []
    ) {
    }

    public static function json(mixed $data, int $status = 200): self
    {
        return new self(
            json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            $status,
            ['Content-Type' => 'application/json; charset=utf-8']
        );
    }

    /** Redirige a una ruta interna de la aplicacion. */
    public static function redirect(string $path): self
    {
        return new self('', 302, ['Location' => View::url($path)]);
    }

    public function send(): void
    {
        http_response_code($this->status);
        $headers = $this->headers + [
            'Content-Type' => 'text/html; charset=utf-8',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'same-origin',
        ];
        foreach ($headers as $name => $value) {
            header("$name: $value");
        }
        echo $this->body;
    }
}
