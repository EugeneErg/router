<?php

declare(strict_types=1);

namespace EugeneErg\Router;

use Generator;

/**
 * A place in the tree of paths.
 *
 * @internal
 */
final class Node
{
    /** @var array<string, Route> by methods */
    public array $routes = [];

    /** @var array<array-key, self> by what is written */
    private array $written = [];

    private ?self $parameter = null;

    /** The place the segment leads to; null for a parameter. */
    public function grow(?string $segment): self
    {
        return $segment === null ? $this->parameter ??= new self() : $this->written[$segment] ??= new self();
    }

    /**
     * The places with routes the path leads to, the most definite first, with the values of the parameters.
     *
     * @param list<string> $segments
     * @param list<string> $values
     *
     * @return Generator<int, array{self, list<string>}>
     */
    public function find(array $segments, array $values = []): Generator
    {
        if ($segments === []) {
            if ($this->routes !== []) {
                yield [$this, $values];
            }

            return;
        }

        $segment = array_shift($segments);

        if (isset($this->written[$segment])) {
            yield from $this->written[$segment]->find($segments, $values);
        }

        if ($this->parameter !== null && $segment !== '') {
            yield from $this->parameter->find($segments, [...$values, $segment]);
        }
    }
}
