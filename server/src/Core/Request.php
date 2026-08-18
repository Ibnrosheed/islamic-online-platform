<?php
declare(strict_types=1);

namespace App\Core;

use App\Exceptions\BadRequestException;

class Request
{
    private string $method;
    private string $uri;
    private string $path;
    private array $queryParams;
    private array $body;
    private array $routeParams = [];
    private array $headers;
    private array $files;
    private string $rawBody;

    public function __construct(
        string $method = 'GET',
        string $uri = '/',
        array $queryParams = [],
        array $body = [],
        array $headers = [],
        array $files = [],
        string $rawBody = ''
    ) {
        $this->method = strtoupper($method);
        $this->uri = $uri;
        $this->path = '/' . trim((string) (parse_url($uri, PHP_URL_PATH) ?? '/'), '/');
        $this->queryParams = $queryParams;
        $this->body = $body;
        $this->headers = $this->normalizeHeaders($headers);
        $this->files = $files;
        $this->rawBody = $rawBody;
    }

    /**
     * Capture incoming HTTP request from PHP globals.
     */
    public static function capture(): self
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $queryParams = $_GET;
        $headers = self::getAllHeaders();
        $files = $_FILES;
        $rawBody = file_get_contents('php://input') ?: '';

        $body = [];
        $contentType = $headers['content-type'] ?? '';

        if (str_contains(strtolower($contentType), 'application/json') || (!empty($rawBody) && ($rawBody[0] === '{' || $rawBody[0] === '['))) {
            if (!empty($rawBody)) {
                $decoded = json_decode($rawBody, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new BadRequestException('Malformed JSON request body: ' . json_last_error_msg());
                }
                $body = is_array($decoded) ? $decoded : [];
            }
        } elseif (!empty($_POST)) {
            $body = $_POST;
        }

        return new self($method, $uri, $queryParams, $body, $headers, $files, $rawBody);
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getUri(): string
    {
        return $this->uri;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getQueryParams(): array
    {
        return $this->queryParams;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->queryParams[$key] ?? $default;
    }

    public function getBody(): array
    {
        return $this->body;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $this->queryParams[$key] ?? $default;
    }

    public function all(): array
    {
        return array_merge($this->queryParams, $this->body, $this->routeParams);
    }

    public function only(array $keys): array
    {
        $data = $this->all();
        $result = [];
        foreach ($keys as $key) {
            if (array_key_exists($key, $data)) {
                $result[$key] = $data[$key];
            }
        }
        return $result;
    }

    public function setRouteParams(array $params): void
    {
        $this->routeParams = $params;
    }

    public function getRouteParams(): array
    {
        return $this->routeParams;
    }

    public function param(string $key, mixed $default = null): mixed
    {
        return $this->routeParams[$key] ?? $default;
    }

    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function getHeader(string $name, ?string $default = null): ?string
    {
        $key = strtolower($name);
        return $this->headers[$key] ?? $default;
    }

    public function getBearerToken(): ?string
    {
        $auth = $this->getHeader('authorization');
        if ($auth && preg_match('/^Bearer\s+(.*)$/i', $auth, $matches)) {
            return trim($matches[1]);
        }
        return null;
    }

    public function getClientIp(): string
    {
        return $_SERVER['HTTP_CF_CONNECTING_IP']
            ?? $_SERVER['HTTP_X_FORWARDED_FOR']
            ?? $_SERVER['REMOTE_ADDR']
            ?? '127.0.0.1';
    }

    public function getUserAgent(): string
    {
        return $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    }

    public function getFiles(): array
    {
        return $this->files;
    }

    public function getRawBody(): string
    {
        return $this->rawBody;
    }

    private function normalizeHeaders(array $headers): array
    {
        $normalized = [];
        foreach ($headers as $key => $value) {
            $normalized[strtolower((string) $key)] = (string) $value;
        }
        return $normalized;
    }

    private static function getAllHeaders(): array
    {
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            if ($headers !== false) {
                return $headers;
            }
        }

        $headers = [];
        foreach ($_SERVER as $name => $value) {
            if (str_starts_with($name, 'HTTP_')) {
                $headerName = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))));
                $headers[$headerName] = $value;
            } elseif (in_array($name, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true)) {
                $headerName = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', $name))));
                $headers[$headerName] = $value;
            }
        }
        return $headers;
    }
}
