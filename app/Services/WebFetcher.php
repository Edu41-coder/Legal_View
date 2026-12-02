<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Descarga paginas publicas. Rechaza direcciones internas (localhost, red
 * local...) para que nadie use el servidor para llegar a ellas (SSRF).
 */
final class WebFetcher
{
    private const MAX_BYTES = 10_000_000;
    private const MAX_REDIRECTS = 5;
    private const TIMEOUT = 25;

    /** @return array{url: string, type: string, body: string} */
    public static function get(string $url): array
    {
        $deadline = time() + self::TIMEOUT;
        for ($i = 0; $i <= self::MAX_REDIRECTS; $i++) {
            $target = self::target($url);
            $result = self::request($target, max(1, $deadline - time()));
            if ($result['location'] === null) {
                return ['url' => $target['url'], 'type' => $result['type'], 'body' => $result['body']];
            }
            $url = self::resolve($target, $result['location']);
        }
        throw new DocumentException('La página redirige demasiadas veces.');
    }

    /** @return array{url: string, scheme: string, host: string, port: int, ip: string, path: string} */
    private static function target(string $url): array
    {
        $parts = parse_url(trim($url));
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower(rtrim($parts['host'] ?? '', '.'));
        if ($host !== '' && preg_match('/[^\x00-\x7F]/', $host)) {
            $host = (string) idn_to_ascii($host);
        }
        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
        if (
            !in_array($scheme, ['http', 'https'], true)
            || !preg_match('/\A[a-z0-9.-]+\z/', $host)
            || !in_array($port, [80, 443], true)
            || isset($parts['user'])
        ) {
            throw new DocumentException('La dirección web no es válida.');
        }

        $ips = gethostbynamel($host) ?: [];
        if ($ips === []) {
            throw new DocumentException('No se encontró esa página web.');
        }
        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE) === false) {
                throw new DocumentException('Esa dirección no está permitida.');
            }
        }

        $path = preg_replace_callback(
            '/[^\x21-\x7E]/',
            static fn (array $m): string => rawurlencode($m[0]),
            ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : '')
        );
        $authority = $host . (isset($parts['port']) ? ":$port" : '');

        return [
            'url' => "$scheme://$authority$path", 'scheme' => $scheme, 'host' => $host,
            'port' => $port, 'ip' => $ips[0], 'path' => $path,
        ];
    }

    /**
     * @param array{url: string, scheme: string, host: string, port: int, ip: string, path: string} $target
     * @return array{type: string, body: string, location: ?string}
     */
    private static function request(array $target, int $timeout): array
    {
        $body = '';
        $location = null;
        $tooBig = false;
        $curl = curl_init($target['url']);
        curl_setopt_array($curl, [
            // Se conecta a la IP ya comprobada, aunque el DNS cambie despues.
            CURLOPT_RESOLVE => ["{$target['host']}:{$target['port']}:{$target['ip']}"],
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_PROXY => '',
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_ENCODING => '',
            CURLOPT_USERAGENT => 'LegalView/1.0',
            CURLOPT_HEADERFUNCTION => static function ($c, string $line) use (&$location): int {
                if (stripos($line, 'location:') === 0) {
                    $location = trim(substr($line, 9));
                }
                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => static function ($c, string $chunk) use (&$body, &$tooBig): int {
                if (strlen($body) + strlen($chunk) > self::MAX_BYTES) {
                    $tooBig = true;
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);
        $ok = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $type = (string) curl_getinfo($curl, CURLINFO_CONTENT_TYPE);

        if ($tooBig) {
            throw new DocumentException('La página es demasiado grande (máximo 10 MB).');
        }
        if ($ok === false) {
            error_log('WebFetcher: ' . $target['host'] . ' ' . curl_error($curl));
            throw new DocumentException('No se pudo abrir la página web.');
        }
        if ($status >= 300 && $status < 400 && $location) {
            return ['type' => $type, 'body' => '', 'location' => $location];
        }
        if ($status !== 200) {
            throw new DocumentException("La página web respondió con un error ($status).");
        }

        return ['type' => $type, 'body' => $body, 'location' => null];
    }

    /** @param array{url: string, scheme: string, host: string, port: int, ip: string, path: string} $from */
    private static function resolve(array $from, string $location): string
    {
        if (preg_match('#\A[a-z][a-z0-9+.-]*:#i', $location)) {
            return $location;
        }
        if (str_starts_with($location, '//')) {
            return $from['scheme'] . ':' . $location;
        }
        $origin = substr($from['url'], 0, -strlen($from['path']));
        if (str_starts_with($location, '/')) {
            return $origin . $location;
        }
        $path = explode('?', $from['path'])[0];

        return $origin . substr($path, 0, (int) strrpos($path, '/') + 1) . $location;
    }
}
