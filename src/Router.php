<?php

declare(strict_types=1);

namespace Dayal\PhpRouter;

use Dayal\PhpRouter\Exceptions\RouteNotFoundException;
use RuntimeException;
use Stringable;
use Throwable;
use UnexpectedValueException;

class Router
{
    /** @var list<Route> */
    private array $routes = [];

    private bool $debug;

    public function __construct(bool $debug = false)
    {
        $this->debug = $debug;
    }

    /**
     * Register a route.
     */
    public function add(string $uri, callable $callback): self
    {
        $this->routes[] = new Route($uri, $callback);

        return $this;
    }

    /**
     * Dispatch the current HTTP request.
     *
     * Callback parameters are passed in route declaration order.
     */
    public function dispatch(): void
    {
        $requestUri = $_SERVER['REQUEST_URI'] ?? '/';

        if (!is_string($requestUri)) {
            $this->sendError(400, '400 - Bad Request');
            return;
        }

        $requestPath = parse_url($requestUri, PHP_URL_PATH);

        if (!is_string($requestPath)) {
            $this->sendError(400, '400 - Bad Request');
            return;
        }

        try {
            $requestPath = self::normalizeRequestPath($requestPath);

            foreach ($this->routes as $route) {
                $params = $route->match($requestPath);

                if ($params === false) {
                    continue;
                }

                $this->runRoute($route, array_values($params));
                return;
            }

            throw new RouteNotFoundException($requestPath);
        } catch (RouteNotFoundException $exception) {
            $this->sendError(
                404,
                $this->debug ? $exception->getMessage() : '404 - Page Not Found'
            );
        } catch (Throwable $exception) {
            error_log('[dayal/php-router] ' . (string) $exception);

            $this->sendError(
                400,
                $this->debug ? $this->formatException($exception) : '400 - Bad Request'
            );
        }
    }

    /**
     * Find a matching route without executing it.
     *
     * @return array{0: Route, 1: array<string, string>}|false
     */
    public function find(string $path): array|false
    {
        $path = self::normalizeRequestPath($path);

        foreach ($this->routes as $route) {
            $params = $route->match($path);

            if ($params !== false) {
                return [$route, $params];
            }
        }

        return false;
    }

    private function runRoute(Route $route, array $parameters): void
    {
        $baseBufferLevel = ob_get_level();

        if (!ob_start()) {
            throw new RuntimeException('Unable to start output buffering.');
        }

        try {
            $result = call_user_func_array($route->getCallback(), $parameters);

            if ($result !== null && !is_string($result) && !$result instanceof Stringable) {
                throw new UnexpectedValueException(
                    'Route callbacks must return string, Stringable or null; ' .
                    get_debug_type($result) . ' returned.'
                );
            }

            if (ob_get_level() <= $baseBufferLevel) {
                throw new RuntimeException(
                    'The route callback closed the router output buffer.'
                );
            }

            // Merge callback-created nested buffers into the router buffer.
            while (ob_get_level() > $baseBufferLevel + 1) {
                $nestedOutput = ob_get_clean();

                if ($nestedOutput === false) {
                    throw new RuntimeException('Unable to collect nested output buffer.');
                }

                echo $nestedOutput;
            }

            $output = ob_get_clean();

            if ($output === false) {
                throw new RuntimeException('Unable to capture route output.');
            }

            if ($result !== null) {
                $output .= (string) $result;
            }

            echo $output;
        } catch (Throwable $exception) {
            $this->cleanBuffers($baseBufferLevel);

            error_log('[dayal/php-router] ' . (string) $exception);

            $this->sendError(
                500,
                $this->debug
                    ? $this->formatException($exception)
                    : '500 - Internal Server Error'
            );
        }
    }

    private function cleanBuffers(int $baseLevel): void
    {
        while (ob_get_level() > $baseLevel) {
            if (!ob_end_clean()) {
                error_log('[dayal/php-router] Failed to clean an output buffer.');
                break;
            }
        }
    }

    private function sendError(int $status, string $message): void
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: text/plain; charset=UTF-8');
        } else {
            error_log('[dayal/php-router] Cannot change HTTP status; headers already sent.');
        }

        echo $message;
    }

    private function formatException(Throwable $exception): string
    {
        $message = sprintf(
            "Router error: %s\nFile: %s\nLine: %d",
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine()
        );

        return htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private static function normalizeRequestPath(string $path): string
    {
        if (str_contains($path, '\\') || preg_match('/[\\x00-\\x1F\\x7F]/', $path)) {
            throw new RuntimeException('Invalid character in request path.');
        }

        $path = '/' . trim($path, '/');
        $path = preg_replace('#/+#', '/', $path) ?? '/';

        return $path === '' ? '/' : $path;
    }
}
