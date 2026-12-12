# dayal/php-router

A lightweight callback-based PHP router for raw PHP projects.

## Requirements

- PHP 8.1 or newer
- Composer

## Installation

Install from Packagist (after the package is published):

```bash
composer require dayal/php-router
```

For local development, add the package as a path repository in your project's `composer.json`:

```json
{
    "repositories": [
        {
            "type": "path",
            "url": "../php-router"
        }
    ],
    "require": {
        "dayal/php-router": "*"
    }
}
```

Then run:

```bash
composer update dayal/php-router
```

## Basic usage

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use Dayal\PhpRouter\Router;

$router = new Router(debug: true);

$router->add('/', function () {
    return '<h1>Home page</h1>';
});

$router->add('/users/{id}', function ($id) {
    return '<h1>User ID: ' . htmlspecialchars($id, ENT_QUOTES, 'UTF-8') . '</h1>';
});

$router->add('/hello/{name}', function ($name) {
    echo '<p>Echo output</p>';

    return '<p>Hello ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</p>';
});

$router->dispatch();
```

## Dynamic parameters

Use `{parameterName}` in a route:

```php
$router->add('/posts/{postId}/comments/{commentId}', function ($postId, $commentId) {
    return "Post: {$postId}; Comment: {$commentId}";
});
```

Parameters are passed to the callback in the order they appear in the route. They are also available as named values when using `find()`.

## Callback output

A route callback may:

- `echo` output and return `null`;
- return a `string`;
- return an object implementing `Stringable`.

If it both echoes and returns a value, echoed output is sent first, followed by the returned value. Other return types produce a 500 response.

## Error handling

By default, debug mode is disabled:

```php
$router = new Router();
```

In production, visitors receive short HTTP error messages while callback exceptions are written to the PHP error log.

For local development:

```php
$router = new Router(debug: true);
```

Debug mode displays exception details. Do not enable it on a public production server.

A missing route produces a `404` response. Invalid request paths produce a `400` response. Callback failures produce a `500` response.

## Route lookup

Use `find()` to check a route without executing its callback:

```php
$match = $router->find('/users/25');

if ($match !== false) {
    [$route, $params] = $match;

    var_dump($route->getUri());
    var_dump($params);
}
```

## Running tests

```bash
composer install
composer test
```

## License

MIT. See [LICENSE](LICENSE).
