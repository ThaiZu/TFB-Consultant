<?php
namespace App\Consultant\core\Http;

use App\Consultant\core\Cookie\CookieManager;
use App\Consultant\core\Support\UserHeaderProvider;

/** HTTP client with a session-scoped, server-directed GET cache. */
class ApiClient
{
    private ?string $jwtToken;
    private $transport;
    private $clock;

    public function __construct(
        private string $baseUrl,
        CookieManager $cookieManager,
        private UserHeaderProvider $userHeaderProvider,
        ?callable $transport = null,
        ?HttpCacheStoreInterface $cacheStore = null,
        ?callable $clock = null
    ) {
        $this->jwtToken = $cookieManager->getAccessToken();
        $this->transport = $transport;
        $this->cacheStore = $cacheStore ?? new SessionHttpCacheStore();
        $this->clock = $clock ?? static fn (): int => time();
    }

    private HttpCacheStoreInterface $cacheStore;

    private function getHeaders(array $extra = []): array
    {
        $headers = [];
        if ($this->jwtToken) $headers[] = 'Authorization: Bearer ' . $this->jwtToken;
        $language = $this->userHeaderProvider->getLanguage();
        if ($language) $headers[] = 'Accept-Language: ' . $language;
        return array_merge($headers, $extra);
    }

    public function where(string $endpoint, array $params, bool $decode_json = true): array
    {
        return $this->get($endpoint . '?' . http_build_query($params), $decode_json);
    }

    public function get(string $endpoint, bool $decode_json = true): array
    {
        $key = $this->cacheKey($endpoint);
        $entry = $this->cacheStore->get($key);
        $now = ($this->clock)();
        if ($entry && empty($entry['etag'])) {
            if (($entry['expires_at'] ?? 0) <= $now) {
                $this->cacheStore->forget($key);
                $entry = null;
            }
        }
        if ($entry && !str_contains((string)($entry['cache_control'] ?? ''), 'no-cache') && ($entry['expires_at'] ?? 0) > $now) {
            return $this->successResponse((string)$entry['body'], (bool)($entry['decode_json'] ?? $decode_json));
        }

        $headers = $this->getHeaders($entry && !empty($entry['etag']) ? ['If-None-Match: ' . $entry['etag']] : []);
        $raw = $this->request('GET', $endpoint, $headers);
        $status = (int)($raw['status'] ?? 0);
        $responseHeaders = $this->parseHeaders((string)($raw['headers'] ?? ''));

        if ($status === 304 && $entry && !empty($entry['etag'])) {
            $cacheControl = $responseHeaders['cache-control'] ?? ($entry['cache_control'] ?? '');
            if (str_contains($cacheControl, 'no-store')) {
                $this->cacheStore->forget($key);
                return $this->successResponse((string)$entry['body'], (bool)($entry['decode_json'] ?? $decode_json));
            }
            $entry['cache_control'] = $cacheControl;
            $entry['expires_at'] = $this->expiry($responseHeaders, $now, $cacheControl);
            $this->cacheStore->put($key, $entry);
            return $this->successResponse((string)$entry['body'], (bool)($entry['decode_json'] ?? $decode_json));
        }
        if (in_array($status, [200, 201, 204], true)) {
            $body = (string)($raw['body'] ?? '');
            $etag = $responseHeaders['etag'] ?? '';
            $cacheControl = $responseHeaders['cache-control'] ?? '';
            if ($etag !== '' && !str_contains($cacheControl, 'no-store')) {
                $this->cacheStore->put($key, [
                    'etag' => $etag, 'body' => $body, 'decode_json' => $decode_json,
                    'created_at' => $now, 'expires_at' => $this->expiry($responseHeaders, $now, $cacheControl),
                    'cache_control' => $cacheControl,
                ]);
            } else {
                $this->cacheStore->forget($key);
            }
            return $this->successResponse($body, $decode_json, (string)($raw['headers'] ?? ''));
        }

        return $this->errorResponse($status, (string)($raw['body'] ?? ''), $raw['transport_error'] ?? null);
    }

    public function login(string $endpoint, array $data): ?array
    {
        $raw = $this->request('POST', $endpoint, $this->getHeaders(['Content-Type: application/json']), json_encode($data));
        return json_decode((string)($raw['body'] ?? ''), true);
    }

    public function post(string $endpoint, array $data): array { return $this->write('POST', $endpoint, $data); }
    public function patch(string $endpoint, array $data): array { return $this->write('PATCH', $endpoint, $data); }
    public function put(string $endpoint, array $data): array { return $this->write('PUT', $endpoint, $data); }

    public function delete(string $endpoint): array
    {
        $raw = $this->request('DELETE', $endpoint, $this->getHeaders());
        $response = $this->writeResponse($raw);
        if ($response['success']) $this->invalidateScope();
        return $response;
    }

    public function postMultipart(string $endpoint, array $fields, array $files = []): array
    {
        if ($this->transport) return $this->write('POST', $endpoint, $fields);
        $payload = $fields;
        foreach ($files as $name => $file) {
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($file['tmp_name'])) continue;
            $payload[$name] = new \CURLFile($file['tmp_name'], $file['type'] ?? 'application/octet-stream', $file['name'] ?? 'upload');
        }
        $raw = $this->curl('POST', $endpoint, $this->getHeaders(), $payload, true);
        $response = $this->writeResponse($raw);
        if ($response['success']) $this->invalidateScope();
        return $response;
    }

    private function write(string $method, string $endpoint, array $data): array
    {
        $raw = $this->request($method, $endpoint, $this->getHeaders(['Content-Type: application/json']), json_encode($data));
        $response = $this->writeResponse($raw);
        if ($response['success']) $this->invalidateScope();
        return $response;
    }

    private function writeResponse(array $raw): array
    {
        $status = (int)($raw['status'] ?? 0);
        $decoded = json_decode((string)($raw['body'] ?? ''), true) ?: [];
        if (in_array($status, [200, 201, 204], true)) {
            return ['success' => true, 'message' => $decoded['message'] ?? null, 'inserted_id' => $decoded['inserted_id'] ?? null, 'data' => $decoded, 'code' => $status];
        }
        return ['success' => false, 'description' => $decoded['description'] ?? $decoded['error'] ?? ($raw['transport_error'] ?? 'Błąd połączenia z API.'), 'code' => $status];
    }

    private function request(string $method, string $endpoint, array $headers, mixed $body = null): array
    {
        if ($this->transport) return ($this->transport)($method, $this->baseUrl . $endpoint, $headers, $body);
        return $this->curl($method, $endpoint, $headers, $body);
    }

    private function curl(string $method, string $endpoint, array $headers, mixed $body = null, bool $multipart = false): array
    {
        $ch = curl_init($this->baseUrl . $endpoint);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        if ($method !== 'GET') curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        $result = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $error = $result === false ? curl_error($ch) : null;
        curl_close($ch);
        return ['status' => $status, 'headers' => $result === false ? '' : substr($result, 0, $headerSize), 'body' => $result === false ? '' : substr($result, $headerSize), 'transport_error' => $error];
    }

    private function successResponse(string $body, bool $decodeJson, string $headers = ''): array
    {
        $response = ['data' => $decodeJson ? (json_decode($body, true) ?? []) : $body, 'success' => true, 'error' => [], 'filename' => ''];
        if (preg_match('/content-disposition:.*filename="([^"]+)"/i', $headers, $matches)) $response['filename'] = $matches[1];
        return $response;
    }

    private function errorResponse(int $status, string $body, ?string $transportError): array
    {
        $decoded = json_decode($body, true) ?: [];
        return ['data' => [], 'success' => false, 'error' => $status, 'code' => $status, 'description' => $decoded['description'] ?? $decoded['error'] ?? $transportError ?? 'Błąd połączenia z API.', 'filename' => ''];
    }

    private function cacheKey(string $endpoint): string
    {
        $parts = parse_url($this->baseUrl . $endpoint);
        parse_str($parts['query'] ?? '', $query);
        $this->sortQuery($query);
        $language = (string)$this->userHeaderProvider->getLanguage();
        $hash = hash('sha256', json_encode(['GET', $this->baseUrl . ($parts['path'] ?? ''), $query, ['accept-language: ' . $language]]));
        return 'get:' . hash('sha256', $this->jwtToken ?: session_id()) . ':' . $hash;
    }

    private function sortQuery(array &$value): void { ksort($value); foreach ($value as &$child) if (is_array($child)) $this->sortQuery($child); }
    private function invalidateScope(): void { $this->cacheStore->forgetByPrefix('get:' . hash('sha256', $this->jwtToken ?: session_id()) . ':'); }
    private function parseHeaders(string $headers): array { $result = []; foreach (preg_split('/\r?\n/', $headers) as $line) if (str_contains($line, ':')) { [$name, $value] = explode(':', $line, 2); $result[strtolower(trim($name))] = trim($value); } return $result; }
    private function expiry(array $headers, int $now, string $cacheControl): int { if (preg_match('/max-age=(\d+)/i', $cacheControl, $m)) return $now + (int)$m[1]; if (!empty($headers['expires']) && ($expires = strtotime($headers['expires'])) !== false) return $expires; return $now + 60; }
}
