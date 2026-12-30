<?php

declare(strict_types=1);

namespace EugeneErg\Router;

use InvalidArgumentException;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * An address: what answers it, and who may open it.
 *
 *     new Route('GET', '/orders/{id}/files/{file}', DownloadFile::class, OwnerOfOrder::class)
 *
 * A name in braces takes one whole segment of the path.
 */
final readonly class Route
{
    /**
     * @internal
     *
     * @var list<null|string> the parts of the path between slashes, null for a parameter
     */
    public array $segments;

    /**
     * @internal
     *
     * @var list<string> the names of the parameters, in the order of the path
     */
    public array $names;

    /**
     * @param class-string<RequestHandlerInterface> $handler a service: it is made only when the address is opened
     * @param Access|class-string<Access>           $access  a service too, when it needs others
     *
     * @throws InvalidArgumentException
     */
    public function __construct(
        public string $method,
        public string $path,
        public string $handler,
        public Access|string $access,
    ) {
        if (preg_match('/^[A-Z]+$/D', $method) !== 1) {
            throw new InvalidArgumentException("{$method} {$path}: a method is written in capital letters.");
        }

        if (!str_starts_with($path, '/')) {
            throw new InvalidArgumentException("{$method} {$path}: a path begins with a slash.");
        }

        $segments = $names = [];

        foreach (explode('/', substr($path, 1)) as $segment) {
            if (preg_match('/^\{([a-zA-Z_]\w*)\}$/D', $segment, $matches) === 1) {
                $segments[] = null;
                $names[] = $matches[1];
            } elseif (preg_match('/[{}%?#]/', $segment) === 1) {
                throw new InvalidArgumentException("{$method} {$path}: a parameter takes a whole segment, as {id}, and the rest is written as it is read, with no %, ? and #.");
            } else {
                $segments[] = $segment;
            }
        }

        if (array_unique($names) !== $names) {
            throw new InvalidArgumentException("{$method} {$path}: two parameters have one name.");
        }

        $this->segments = $segments;
        $this->names = $names;
    }
}
