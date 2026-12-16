<?php

declare(strict_types=1);

class HttpClient
{
    private string $baseUrl;
    private string $cookieFile;

    public function __construct(string $baseUrl)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $tmp = tempnam(sys_get_temp_dir(), 'mp_e2e_cookie_');
        if ($tmp === false) {
            throw new RuntimeException('Cannot create temporary cookie jar file.');
        }
        $this->cookieFile = $tmp;
    }

    public function __destruct()
    {
        if (is_file($this->cookieFile)) {
            @unlink($this->cookieFile);
        }
    }

    /**
     * @return array{status:int, headers:array<string, array<int, string>>, location:?string, body:string}
     */
    public function get(string $path, bool $followRedirects = false): array
    {
        return $this->request('GET', $path, null, $followRedirects);
    }

    /**
     * @return array{status:int, headers:array<string, array<int, string>>, location:?string, body:string}
     */
    public function post(string $path, array $data = [], bool $followRedirects = false): array
    {
        return $this->request('POST', $path, $data, $followRedirects);
    }

    public function extractCsrfToken(string $html): ?string
    {
        if (preg_match('/name="_csrf_token"\s+value="([^"]+)"/i', $html, $m)) {
            return html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
        }
        return null;
    }

    public function fetchCsrfToken(string $path = '/login'): string
    {
        $res = $this->get($path, true);
        $token = $this->extractCsrfToken($res['body']);
        if ($token === null || $token === '') {
            throw new RuntimeException("Could not extract CSRF token from {$path} (HTTP {$res['status']}).");
        }
        return $token;
    }

    /**
     * @return array{status:int, headers:array<string, array<int, string>>, location:?string, body:string}
     */
    private function request(string $method, string $path, ?array $postData, bool $followRedirects): array
    {
        $url = str_starts_with($path, 'http://') || str_starts_with($path, 'https://')
            ? $path
            : $this->baseUrl . '/' . ltrim($path, '/');

        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('Failed to initialize cURL.');
        }

        $headers = [];
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => false,
            CURLOPT_FOLLOWLOCATION => $followRedirects,
            CURLOPT_MAXREDIRS      => 10,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_COOKIEJAR      => $this->cookieFile,
            CURLOPT_COOKIEFILE     => $this->cookieFile,
            CURLOPT_HEADERFUNCTION => static function ($curl, string $headerLine) use (&$headers): int {
                $len = strlen($headerLine);
                $parts = explode(':', $headerLine, 2);
                if (count($parts) === 2) {
                    $key = strtolower(trim($parts[0]));
                    $headers[$key][] = trim($parts[1]);
                }
                return $len;
            },
        ]);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData ?? []));
        }

        $body = curl_exec($ch);
        if ($body === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new RuntimeException("HTTP {$method} {$url} failed: {$err}");
        }

        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $locations = $headers['location'] ?? [];
        $location = $locations !== [] ? end($locations) : null;

        return [
            'status'   => $status,
            'headers'  => $headers,
            'location' => is_string($location) ? $location : null,
            'body'     => (string) $body,
        ];
    }
}
