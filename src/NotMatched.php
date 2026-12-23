<?php

declare(strict_types=1);

namespace EugeneErg\Router;

/** No route is for the request. */
final readonly class NotMatched
{
    /** @param list<string> $methods those the address may be opened by; none, when there is no such address */
    public function __construct(public array $methods = []) {}
}
