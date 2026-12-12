<?php

declare(strict_types=1);

namespace Dayal\PhpRouter;

use InvalidArgumentException;
use Stringable;

class Route
{
    private string $uri;

    /** @var callable */
    private $callback;

    public function __construct(string $uri, callable $callback)
    {
        $this->uri = self::normalizePath($uri);
        $this->callback = $callback;

        $this->validateRoute();
    }

    public function getUri(): string
    {
        return $this->uri;
    }

    /**
     * @return callable
     */
    public function getCallback(): callable
    {
        return $this->callback;
    }

    /**
     * Match a request path and return named parameters, or false.
     *
     * @return array<string, string>|false
     */
    public function match(string $requestPath): array|false
    {
        $routeSegments = self::segments($this->uri);
        $requestSegments = self::segments(self::normalizePath($requestPath));

        if (count($routeSegments) !== count($requestSegments)) {
            return false;
        }

        $params = [];

        foreach ($routeSegments as $index => $routeSegment) {
            $requestSegment = $requestSegments[$index];

            $routeValue = self::decodeSegment($routeSegment);
            $requestValue = self::decodeSegment($requestSegment);

            // An encoded slash must not create a hidden path separator.
            if (
                str_contains($routeValue, '/') ||
                str_contains($routeValue, '\\') ||
                str_contains($requestValue, '/') ||
                str_contains($requestValue, '\\')
            ) {
                return false;
            }

            if (preg_match('/^\\{([a-zA-Z_][a-zA-Z0-9_]*)\\}$/', $routeSegment, $matches)) {
                $params[$matches[1]] = $requestValue;
                continue;
            }

            if ($routeValue !== $requestValue) {
                return false;
            }
        }

        return $params;
    }

    private function validateRoute(): void
    {
        $parameterNames = [];

        foreach (self::segments($this->uri) as $segment) {
            $decoded = self::decodeSegment($segment);

            if (str_contains($decoded, '/') || str_contains($decoded, '\\')) {
                throw new InvalidArgumentException(
                    'Encoded slash or backslash is not allowed in route segments.'
                );
            }

            if (preg_match('/^\\{([a-zA-Z_][a-zA-Z0-9_]*)\\}$/', $segment, $matches)) {
                $name = $matches[1];

                if (isset($parameterNames[$name])) {
                    throw new InvalidArgumentException("Duplicate route parameter: {$name}");
                }

                $parameterNames[$name] = true;
                continue;
            }

            if (str_contains($segment, '{') || str_contains($segment, '}')) {
                throw new InvalidArgumentException("Invalid route parameter syntax: {$segment}");
            }
        }
    }

    private static function normalizePath(string $path): string
    {
        $path = trim($path);

        if (str_contains($path, '?') || str_contains($path, '#')) {
            throw new InvalidArgumentException(
                'Route paths must not contain query strings or fragments.'
            );
        }

        if (str_contains($path, '\\') || preg_match('/[\\x00-\\x1F\\x7F]/', $path)) {
            throw new InvalidArgumentException('Invalid character in URL path.');
        }

        $path = '/' . trim($path, '/');
        $path = preg_replace('#/+#', '/', $path) ?? '/';

        return $path === '' ? '/' : $path;
    }

    /**
     * @return list<string>
     */
    private static function segments(string $path): array
    {
        return $path === '/' ? [] : explode('/', trim($path, '/'));
    }

    private static function decodeSegment(string $segment): string
    {
        if (preg_match('/%(?![a-fA-F0-9]{2})/', $segment)) {
            throw new InvalidArgumentException('Malformed percent-encoding in URL path.');
        }

        $decoded = rawurldecode($segment);

        if (preg_match('/[\\x00-\\x1F\\x7F]/', $decoded)) {
            throw new InvalidArgumentException('Control characters are not allowed in URL segments.');
        }

        return $decoded;
    }
}
