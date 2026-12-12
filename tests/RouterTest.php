<?php

declare(strict_types=1);

namespace Dayal\PhpRouter\Tests;

use Dayal\PhpRouter\Router;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class RouterTest extends TestCase
{
    public function testItRegistersAndFindsStaticRoute(): void
    {
        $router = new Router();
        $router->add('/about', static fn () => 'About');

        $match = $router->find('/about');

        self::assertNotFalse($match);
        self::assertSame([], $match[1]);
    }

    public function testItExtractsDynamicParameters(): void
    {
        $router = new Router();
        $router->add('/users/{id}', static fn ($id) => $id);

        $match = $router->find('/users/42');

        self::assertNotFalse($match);
        self::assertSame(['id' => '42'], $match[1]);
    }

    public function testItDecodesEncodedStaticAndDynamicSegments(): void
    {
        $router = new Router();
        $router->add('/hello world/{name}', static fn ($name) => $name);

        $match = $router->find('/hello%20world/Dayal%20Roy');

        self::assertNotFalse($match);
        self::assertSame(['name' => 'Dayal Roy'], $match[1]);
    }

    public function testItRejectsDuplicateParameterNames(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new \Dayal\PhpRouter\Route(
            '/users/{id}/orders/{id}',
            static fn () => null
        );
    }

    public function testItDoesNotMatchEncodedSlashInParameter(): void
    {
        $router = new Router();
        $router->add('/users/{name}', static fn ($name) => $name);

        self::assertFalse($router->find('/users/a%2Fb'));
    }
}
