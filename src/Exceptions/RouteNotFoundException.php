<?php

declare(strict_types=1);

namespace Dayal\PhpRouter\Exceptions;

use RuntimeException;

class RouteNotFoundException extends RuntimeException
{
    public function __construct(string $path)
    {
        parent::__construct(sprintf('No route matched the request path "%s".', $path));
    }
}
