<?php
namespace App\Consultant\core\Http;

use App\Consultant\core\Cookie\CookieManager;
use App\Consultant\core\Support\UserHeaderProvider;

/**
 * HTTP client with a session-scoped, server-directed GET cache.
 *
 * The class keeps the newer cache/transport abstraction while preserving
 * parallel GETs and performance instrumentation used by the consultant app.
 */
class ApiClient
{
    private const MAX_PARALLEL = 24;

    private $transport;
    private $clock;
    private HttpCacheStoreInterface $cacheStore;

    /** @var array{calls:int,cached:int,failed:int,ms:float} */
    private array $stats = [
        'calls' => 0,
        'cached' => 0,
        'failed' => 0,
        'ms' => 0.0,
    ];

    public function __construct(
        private string $baseUrl,
        private CookieManager $cookieManager,
        private UserHeaderProvider $userHeaderProvider,
        ?callable $transport = null,
        ?HttpCacheStoreInterface $cacheStore = null,
        ?callable $clock = null
    ) {
        $this->transport = $transport;
        $this->cacheStore = $cacheStore ?? new SessionHttpCacheStore();
        $this->clock = $clock ?? static fn (): int => time();
    }

    /** @return array{calls:int,cached:int,failed:int,ms:int} */
    public function stats(): array
    {
        return [
            'calls' => $this->stats['calls'],
            'cached' => $this->stats['cached'],
            'failed' => $this->stats['failed'],
            'ms' => (int) round($this->stats['ms']),
        ];
    }

    /**
     * Stable user identifier used by PerfRecorder and as the cache namespace.
     * The access token itself may rotate during the request, so it must not be
     * used as the cache identity.
     */
    public function userKey(): string
    {
        $token = $this->cookieManager->getAccessToken();

        if (!$token) {
            return session_id() !== '' ? 'session_' . substr(hash('sha256', session_id()), 0, 16) : 'anon';
        }

        $parts = explode('.', $token);
        if (count($parts) === 3) {
            $payload = strtr($parts[1], '-_', '+/');
            $padding = strlen($payload) % 4;
            if ($padding !== 0) {
                $payload .= str_repeat('=', 4 - $padding);
            }

            $decoded = base64_decode($payload, true);
            $claims = $decoded !== false ? json_decode($decoded, true) : null;

            if (is_array($claims)) {
                foreach (['mid', 'membership_id', 'usr_membership', 'sub', 'user_id', 'id'] as $key) {
                    if (isset($claims[$key]) && is_scalar($claims[$key]) && (string) $claims[$key] !== '') {
                        return 'u' . preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $claims[$key]);
                    }
                }
            }
        }

        return 'token_' . substr(hash('sha256', $token), 0, 16);
    }

    private function getHeaders(array $extra = []): array
    {
        $headers = [];

        // Read the token for every request. Auth middleware may refresh it
        // after ApiClient has already been constructed.
        $token = $this->cookieManager->getAccessToken();
        if ($token) {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        $language = $this->userHeaderProvider->getLanguage();
        if ($language) {
            $headers[] = 'Accept-Language: ' . $language;
        }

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

        if (
            $entry
            && !str_contains((string) ($entry['cache_control'] ?? ''), 'no-cache')
            && ($entry['expires_at'] ?? 0) > $now
        ) {
            $this->stats['cached']++;
            return $this->successResponse(
                (string) $entry['body'],
                (bool) ($entry['decode_json'] ?? $decode_json)
            );
        }

        $headers = $this->getHeaders(
            $entry && !empty($entry['etag'])
                ? ['If-None-Match: ' . $entry['etag']]
                : []
        );

        $t0 = microtime(true);
        $raw = $this->request('GET', $endpoint, $headers);
        $this->stats['ms'] += (microtime(true) - $t0) * 1000;
        $this->stats['calls']++;

        $status = (int) ($raw['status'] ?? 0);
        $responseHeaders = $this->parseHeaders((string) ($raw['headers'] ?? ''));

        if ($status === 304 && $entry && !empty($entry['etag'])) {
            $cacheControl = $responseHeaders['cache-control'] ?? ($entry['cache_control'] ?? '');

            if (str_contains($cacheControl, 'no-store')) {
                $this->cacheStore->forget($key);
                return $this->successResponse(
                    (string) $entry['body'],
                    (bool) ($entry['decode_json'] ?? $decode_json)
                );
            }

            $entry['cache_control'] = $cacheControl;
            $entry['expires_at'] = $this->expiry($responseHeaders, $now, $cacheControl);
            $this->cacheStore->put($key, $entry);

            return $this->successResponse(
                (string) $entry['body'],
                (bool) ($entry['decode_json'] ?? $decode_json)
            );
        }

        if (in_array($status, [200, 201, 204], true)) {
            return $this->cacheSuccessfulGet($endpoint, $raw, $decode_json, $now);
        }

        $this->stats['failed']++;
        return $this->errorResponse(
            $status,
            (string) ($raw['body'] ?? ''),
            $raw['transport_error'] ?? null
        );
    }

    /**
     * Fetch multiple GET endpoints in parallel.
     *
     * Fresh entries already present in HttpCacheStoreInterface are returned
     * immediately. Missing/stale entries are fetched in batches of MAX_PARALLEL.
     * When an injected transport is used (tests), requests are executed through
     * get() so the transport abstraction remains fully testable.
     *
     * @param string[] $endpoints
     * @return array<string,array>
     */
    public function getMany(array $endpoints): array
    {
        $endpoints = array_values(array_unique($endpoints));
        $out = [];
        $toFetch = [];

        if ($this->transport) {
            foreach ($endpoints as $endpoint) {
                $out[$endpoint] = $this->get($endpoint);
            }
            return $out;
        }

        $now = ($this->clock)();

        foreach ($endpoints as $endpoint) {
            $entry = $this->cacheStore->get($this->cacheKey($endpoint));

            if (
                $entry
                && !str_contains((string) ($entry['cache_control'] ?? ''), 'no-cache')
                && ($entry['expires_at'] ?? 0) > $now
            ) {
                $this->stats['cached']++;
                $out[$endpoint] = $this->successResponse(
                    (string) $entry['body'],
                    (bool) ($entry['decode_json'] ?? true)
                );
                continue;
            }

            $toFetch[] = $endpoint;
        }

        if ($toFetch === []) {
            return $out;
        }

        if (count($toFetch) === 1) {
            $out[$toFetch[0]] = $this->get($toFetch[0]);
            return $out;
        }

        foreach (array_chunk($toFetch, self::MAX_PARALLEL) as $chunk) {
            $out += $this->fetchParallel($chunk);
        }

        return $out;
    }

    /**
     * @param string[] $endpoints
     * @return array<string,array>
     */
    private function fetchParallel(array $endpoints): array
    {
        $out = [];
        $mh = curl_multi_init();
        $handles = [];

        foreach ($endpoints as $endpoint) {
            $ch = curl_init($this->baseUrl . $endpoint);
            $this->configureGetHandle($ch, $this->getHeaders());
            curl_multi_add_handle($mh, $ch);
            $handles[$endpoint] = $ch;
        }

        $t0 = microtime(true);

        do {
            $status = curl_multi_exec($mh, $running);

            if ($running) {
                $selected = curl_multi_select($mh, 1.0);
                if ($selected === -1) {
                    usleep(1000);
                }
            }
        } while ($running && $status === CURLM_OK);

        $this->stats['ms'] += (microtime(true) - $t0) * 1000;
        $this->stats['calls'] += count($endpoints);

        $now = ($this->clock)();

        foreach ($handles as $endpoint => $ch) {
            $result = curl_multi_getcontent($ch);
            $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            $curlError = curl_error($ch);

            $raw = [
                'status' => $statusCode,
                'headers' => $result === false ? '' : substr((string) $result, 0, $headerSize),
                'body' => $result === false ? '' : substr((string) $result, $headerSize),
                'transport_error' => $result === false || $curlError !== '' ? $curlError : null,
            ];

            if (in_array($statusCode, [200, 201, 204], true)) {
                $out[$endpoint] = $this->cacheSuccessfulGet($endpoint, $raw, true, $now);
            } else {
                $this->stats['failed']++;
                $out[$endpoint] = $this->errorResponse(
                    $statusCode,
                    (string) $raw['body'],
                    $raw['transport_error']
                );
            }

            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }

        curl_multi_close($mh);

        return $out;
    }

    public function login(string $endpoint, array $data): ?array
    {
        $raw = $this->request(
            'POST',
            $endpoint,
            $this->getHeaders(['Content-Type: application/json']),
            json_encode($data)
        );

        if (!empty($raw['transport_error'])) {
            error_log('[auth] POST ' . $endpoint . ' — connection error: ' . $raw['transport_error']);
            return ['error_code' => 'CONNECTION_ERROR'];
        }

        $decoded = json_decode((string) ($raw['body'] ?? ''), true);
        $status = (int) ($raw['status'] ?? 0);

        if (!in_array($status, [200, 201], true)) {
            error_log(
                '[auth] POST ' . $endpoint . ' — HTTP ' . $status
                . ' body=' . substr((string) ($raw['body'] ?? ''), 0, 300)
            );
        }

        return is_array($decoded) ? $decoded : ['error_code' => 'BAD_RESPONSE'];
    }

    /**
     * Diagnostic login variant used by the existing auth diagnostic screen.
     */
    public function loginDebug(string $endpoint, array $data): array
    {
        $raw = $this->request(
            'POST',
            $endpoint,
            $this->getHeaders(['Content-Type: application/json']),
            json_encode($data)
        );

        $body = (string) ($raw['body'] ?? '');

        return [
            'url' => $this->baseUrl . $endpoint,
            'status' => (int) ($raw['status'] ?? 0),
            'curl_error' => (string) ($raw['transport_error'] ?? ''),
            'body' => $body,
            'json' => json_decode($body, true),
        ];
    }

    public function post(string $endpoint, array $data): array
    {
        return $this->write('POST', $endpoint, $data);
    }

    public function patch(string $endpoint, array $data): array
    {
        return $this->write('PATCH', $endpoint, $data);
    }

    public function put(string $endpoint, array $data): array
    {
        return $this->write('PUT', $endpoint, $data);
    }

    public function delete(string $endpoint): array
    {
        $raw = $this->request('DELETE', $endpoint, $this->getHeaders());
        $response = $this->writeResponse($raw);

        if ($response['success']) {
            $this->invalidateScope();
        }

        return $response;
    }

    public function postMultipart(string $endpoint, array $fields, array $files = []): array
    {
        if ($this->transport) {
            return $this->write('POST', $endpoint, $fields);
        }

        $payload = $fields;

        foreach ($files as $name => $file) {
            if (
                ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
                || empty($file['tmp_name'])
                || !is_file($file['tmp_name'])
            ) {
                continue;
            }

            $payload[$name] = new \CURLFile(
                $file['tmp_name'],
                $file['type'] ?? 'application/octet-stream',
                $file['name'] ?? ('upload_' . time())
            );
        }

        $raw = $this->curl('POST', $endpoint, $this->getHeaders(), $payload, true);
        $response = $this->writeResponse($raw);

        if ($response['success']) {
            $this->invalidateScope();
        }

        return $response;
    }

    /** Public compatibility method used by the merged codebase. */
    public function purgeCache(): void
    {
        $this->invalidateScope();
    }

    private function write(string $method, string $endpoint, array $data): array
    {
        $raw = $this->request(
            $method,
            $endpoint,
            $this->getHeaders(['Content-Type: application/json']),
            json_encode($data)
        );

        $response = $this->writeResponse($raw);

        if ($response['success']) {
            $this->invalidateScope();
        }

        return $response;
    }

    private function writeResponse(array $raw): array
    {
        $status = (int) ($raw['status'] ?? 0);
        $body = (string) ($raw['body'] ?? '');
        $decoded = json_decode($body, true);
        $decodedArray = is_array($decoded) ? $decoded : [];

        if (in_array($status, [200, 201, 204], true)) {
            return [
                'success' => true,
                'message' => $decodedArray['message'] ?? null,
                'inserted_id' => $decodedArray['inserted_id'] ?? null,
                'data' => $decodedArray,
                'code' => $status,
            ];
        }

        $description = $decodedArray['description']
            ?? $decodedArray['error']
            ?? ($raw['transport_error'] ?? 'Błąd połączenia z API.');

        return [
            'success' => false,
            'description' => $description,
            'code' => $status,
            'transport' => $raw['transport_error'] ?? null,
            'response' => $decodedArray ?: null,
            'raw' => mb_substr($body, 0, 600),
        ];
    }

    private function request(string $method, string $endpoint, array $headers, mixed $body = null): array
    {
        if ($this->transport) {
            return ($this->transport)($method, $this->baseUrl . $endpoint, $headers, $body);
        }

        return $this->curl($method, $endpoint, $headers, $body);
    }

    private function curl(
        string $method,
        string $endpoint,
        array $headers,
        mixed $body = null,
        bool $multipart = false
    ): array {
        $ch = curl_init($this->baseUrl . $endpoint);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, $method === 'GET' ? 10 : 20);
        curl_setopt($ch, CURLOPT_ENCODING, '');
        curl_setopt($ch, CURLOPT_TCP_KEEPALIVE, 1);

        if ($method !== 'GET') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        }

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $result = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $error = $result === false ? curl_error($ch) : null;

        curl_close($ch);

        return [
            'status' => $status,
            'headers' => $result === false ? '' : substr((string) $result, 0, $headerSize),
            'body' => $result === false ? '' : substr((string) $result, $headerSize),
            'transport_error' => $error,
        ];
    }

    private function configureGetHandle(\CurlHandle $ch, array $headers): void
    {
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_ENCODING, '');
        curl_setopt($ch, CURLOPT_TCP_KEEPALIVE, 1);
    }

    private function cacheSuccessfulGet(
        string $endpoint,
        array $raw,
        bool $decodeJson,
        ?int $now = null
    ): array {
        $now ??= ($this->clock)();
        $body = (string) ($raw['body'] ?? '');
        $responseHeaders = $this->parseHeaders((string) ($raw['headers'] ?? ''));
        $etag = $responseHeaders['etag'] ?? '';
        $cacheControl = $responseHeaders['cache-control'] ?? '';
        $key = $this->cacheKey($endpoint);

        if ($etag !== '' && !str_contains($cacheControl, 'no-store')) {
            $this->cacheStore->put($key, [
                'etag' => $etag,
                'body' => $body,
                'decode_json' => $decodeJson,
                'created_at' => $now,
                'expires_at' => $this->expiry($responseHeaders, $now, $cacheControl),
                'cache_control' => $cacheControl,
            ]);
        } else {
            $this->cacheStore->forget($key);
        }

        return $this->successResponse(
            $body,
            $decodeJson,
            (string) ($raw['headers'] ?? '')
        );
    }

    private function successResponse(string $body, bool $decodeJson, string $headers = ''): array
    {
        $response = [
            'data' => $decodeJson ? (json_decode($body, true) ?? []) : $body,
            'success' => true,
            'error' => [],
            'filename' => '',
        ];

        if (preg_match('/content-disposition:.*filename="([^"]+)"/i', $headers, $matches)) {
            $response['filename'] = $matches[1];
        }

        return $response;
    }

    private function errorResponse(int $status, string $body, ?string $transportError): array
    {
        $decoded = json_decode($body, true);
        $decodedArray = is_array($decoded) ? $decoded : [];

        return [
            'data' => [],
            'success' => false,
            'error' => $status,
            'code' => $status,
            'description' => $decodedArray['description']
                ?? $decodedArray['error']
                ?? $transportError
                ?? 'Błąd połączenia z API.',
            'filename' => '',
            'transport' => $transportError,
            'response' => $decodedArray ?: null,
            'raw' => mb_substr($body, 0, 600),
        ];
    }

    private function cacheKey(string $endpoint): string
    {
        $parts = parse_url($this->baseUrl . $endpoint);
        parse_str($parts['query'] ?? '', $query);
        $this->sortQuery($query);

        $language = (string) $this->userHeaderProvider->getLanguage();
        $hash = hash(
            'sha256',
            json_encode([
                'GET',
                $this->baseUrl . ($parts['path'] ?? ''),
                $query,
                ['accept-language: ' . $language],
            ])
        );

        return 'get:' . hash('sha256', $this->userKey()) . ':' . $hash;
    }

    private function sortQuery(array &$value): void
    {
        ksort($value);

        foreach ($value as &$child) {
            if (is_array($child)) {
                $this->sortQuery($child);
            }
        }
    }

    private function invalidateScope(): void
    {
        $this->cacheStore->forgetByPrefix(
            'get:' . hash('sha256', $this->userKey()) . ':'
        );
    }

    private function parseHeaders(string $headers): array
    {
        $result = [];

        foreach (preg_split('/\r?\n/', $headers) as $line) {
            if (!str_contains($line, ':')) {
                continue;
            }

            [$name, $value] = explode(':', $line, 2);
            $result[strtolower(trim($name))] = trim($value);
        }

        return $result;
    }

    private function expiry(array $headers, int $now, string $cacheControl): int
    {
        if (preg_match('/max-age=(\d+)/i', $cacheControl, $matches)) {
            return $now + (int) $matches[1];
        }

        if (!empty($headers['expires'])) {
            $expires = strtotime($headers['expires']);
            if ($expires !== false) {
                return $expires;
            }
        }

        return $now + 60;
    }
}
