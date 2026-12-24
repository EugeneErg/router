<?php

declare(strict_types=1);

namespace EugeneErg\Router\Tests;

use ArrayObject;
use EugeneErg\Router\Access;
use EugeneErg\Router\BareRefusals;
use EugeneErg\Router\Caller;
use EugeneErg\Router\Decision;
use EugeneErg\Router\ForEveryone;
use EugeneErg\Router\Group;
use EugeneErg\Router\Matched;
use EugeneErg\Router\NotMatched;
use EugeneErg\Router\Route;
use EugeneErg\Router\RouteGroup;
use EugeneErg\Router\Router;
use EugeneErg\Router\Routes;
use InvalidArgumentException;
use LogicException;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use Override;
use PHPUnit\Framework\Attributes\CoversNamespace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use stdClass;

/**
 * @internal
 */
#[CoversNamespace('EugeneErg\Router')]
final class RouterTest extends TestCase
{
    /** @param null|array<string, string> $parameters */
    #[DataProvider('provideARequestComesToItsRouteCases')]
    public function testARequestComesToItsRoute(string $method, string $path, ?string $route, ?array $parameters = []): void
    {
        $all = [
            new Route('GET', '/', Show::class, new ForEveryone()),
            new Route('GET', '/orders/{id}', Show::class, new ForEveryone()),
            new Route('DELETE', '/orders/{number}', Show::class, new ForEveryone()),
            new Route('GET', '/orders/new', Show::class, new ForEveryone()),
            new Route('GET', '/orders/{id}/files/{file}', Show::class, new ForEveryone()),
            new Route('GET', '/orders/new/{tab}/main', Show::class, new ForEveryone()),
            new Route('GET', '/404', Show::class, new ForEveryone()),
        ];

        foreach ([$all, array_reverse($all)] as $routes) { // their order does not matter
            $matched = (new Routes(...$routes))->match($method, $path);
            self::assertSame($route, $matched instanceof Matched ? "{$matched->route->method} {$matched->route->path}" : null);
            self::assertSame($parameters, $matched instanceof Matched ? $matched->parameters : null);
        }
    }

    /** @return iterable<array{0: string, 1: string, 2: null|string, 3?: null|array<string, string>}> */
    public static function provideARequestComesToItsRouteCases(): iterable
    {
        yield ['GET', '/', 'GET /'];

        yield ['GET', '', 'GET /'];

        yield ['GET', '/orders/5', 'GET /orders/{id}', ['id' => '5']];

        yield ['DELETE', '/orders/5', 'DELETE /orders/{number}', ['number' => '5']];

        yield ['HEAD', '/orders/5', 'GET /orders/{id}', ['id' => '5']];

        yield ['GET', '/orders/new', 'GET /orders/new'];

        yield ['DELETE', '/orders/new', 'DELETE /orders/{number}', ['number' => 'new']];

        yield ['GET', '/orders/new/files/a', 'GET /orders/{id}/files/{file}', ['id' => 'new', 'file' => 'a']];

        yield ['GET', '/orders/new/files/main', 'GET /orders/new/{tab}/main', ['tab' => 'files']];

        yield ['GET', '/orders/5/files/a%2Fb%20c+d', 'GET /orders/{id}/files/{file}', ['id' => '5', 'file' => 'a/b c+d']];

        yield ['GET', '/404', 'GET /404'];

        yield ['GET', '/orders', null, null];

        yield ['GET', '/orders/', null, null];

        yield ['GET', '/orders/5/', null, null];

        yield ['GET', '/Orders/5', null, null];

        yield ['POST', '/orders/5', null, null];
    }

    public function testMethodsOfAnAddress(): void
    {
        $routes = new Routes(
            new Route('GET', '/orders/new', Show::class, new ForEveryone()),
            new Route('PUT', '/orders/new', Show::class, new ForEveryone()),
            new Route('GET', '/orders/{id}', Show::class, new ForEveryone()),
            new Route('DELETE', '/orders/{id}', Show::class, new ForEveryone()),
            new Route('POST', '/orders', Show::class, new ForEveryone()),
        );

        self::assertEquals(new NotMatched(['GET', 'PUT', 'DELETE', 'HEAD']), $routes->match('POST', '/orders/new'));
        self::assertEquals(new NotMatched(['POST']), $routes->match('HEAD', '/orders'));
        self::assertEquals(new NotMatched(), $routes->match('GET', '/nothing'));
    }

    #[DataProvider('provideAWrongRouteCases')]
    public function testAWrongRoute(string $message, string $method, string $path): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        new Route($method, $path, Show::class, new ForEveryone());
    }

    /** @return iterable<array{string, string, string}> */
    public static function provideAWrongRouteCases(): iterable
    {
        yield ['get /a: a method', 'get', '/a'];

        yield ['a method', "GET\n", '/a'];

        yield ['a method', 'GET|POST', '/a'];

        yield ['a method', '-GET', '/a'];

        yield ['GET a: a path begins with a slash.', 'GET', 'a'];

        yield ['GET /a/x{id}: a parameter takes a whole segment', 'GET', '/a/x{id}'];

        yield ['whole segment', 'GET', '/{id}.json'];

        yield ['whole segment', 'GET', '/{1}'];

        yield ['whole segment', 'GET', "/{id}\n"];

        yield ['whole segment', 'GET', '/a%20b'];

        yield ['GET /{id}/{id}: two parameters have one name.', 'GET', '/{id}/{id}'];
    }

    public function testTwoRoutesForTheSame(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('GET /a/{y} of ' . Show::class . ' and /a/{x} of ' . Show::class . ' are for the same requests.');
        new Routes(new Route('GET', '/a/{x}', Show::class, new ForEveryone()), new Route('GET', '/a/{y}', Show::class, new ForEveryone()));
    }

    public function testClassesOfRoutes(): void
    {
        $good = new Route('GET', '/a', Show::class, ByHeader::class);
        $bad = new Route('POST', '/a', stdClass::class, 'App\Nothing'); // @phpstan-ignore argument.type, argument.type

        self::assertSame([
            'POST /a: stdClass is no Psr\Http\Server\RequestHandlerInterface.',
            'POST /a: App\Nothing is no EugeneErg\Router\Access.',
        ], (new Routes(first: $bad, second: $good))->problems());
        self::assertSame([$bad, $good], (new Routes(first: $bad, second: $good))->all);
    }

    /** @param array<string, string> $headers */
    #[DataProvider('provideAnAnswerCases')]
    public function testAnAnswer(int $status, string $body, string $method, string $path, array $headers = []): void
    {
        $answer = self::router()->handle(new ServerRequest($method, "http://localhost{$path}", $headers));

        self::assertSame([$status, $body], [$answer->getStatusCode(), (string) $answer->getBody()]);
    }

    /** @return iterable<array{0: int, 1: string, 2: string, 3: string, 4?: array<string, string>}> */
    public static function provideAnAnswerCases(): iterable
    {
        yield [200, 'open 5', 'GET', '/open/5?id=6'];

        yield [200, 'closed 5', 'GET', '/closed/5', ['User' => '5']];

        yield [401, '', 'GET', '/closed/5'];

        yield [403, '', 'GET', '/closed/5', ['User' => '6']];

        yield [404, '', 'GET', '/nothing'];

        yield [405, '', 'POST', '/open/5'];
    }

    public function testTheMethodsAreTold(): void
    {
        self::assertSame('GET, HEAD', self::router()->handle(new ServerRequest('POST', '/open/5'))->getHeaderLine('Allow'));
    }

    public function testAHandlerIsNotMadeForOneWhoMayNot(): void
    {
        $answer = self::router()->handle(new ServerRequest('GET', '/broken', ['User' => 'x']));
        self::assertSame(403, $answer->getStatusCode());
    }

    public function testAGroupHasOneAccess(): void
    {
        $access = new ForEveryone();
        $group = new class implements RouteGroup {
            #[Override]
            public function define(Group $routes): void
            {
                $routes->get('/a', Show::class);
                $routes->post('/a', Show::class);
                $routes->put('/a', Show::class);
                $routes->patch('/a', Show::class);
                $routes->delete('/a/{id}', Show::class);
                $routes->route('OPTIONS', '/a', Show::class);
            }
        };

        self::assertEquals([
            new Route('GET', '/a', Show::class, $access),
            new Route('POST', '/a', Show::class, $access),
            new Route('PUT', '/a', Show::class, $access),
            new Route('PATCH', '/a', Show::class, $access),
            new Route('DELETE', '/a/{id}', Show::class, $access),
            new Route('OPTIONS', '/a', Show::class, $access),
        ], Group::of($access, $group));
        self::assertSame(array_fill(0, 6, ByHeader::class), array_column(Group::of(ByHeader::class, $group), 'access'));
    }

    public function testTheHandlerKnowsWhoAsks(): void
    {
        $access = new class implements Access {
            #[Override]
            public function decide(ServerRequestInterface $request): Caller|Decision
            {
                return $request->hasHeader('User') ? new Caller(new ArrayObject([$request->getHeaderLine('User')])) : Decision::Allowed;
            }
        };
        $handler = new class implements RequestHandlerInterface {
            #[Override]
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Response(200, [], json_encode(Caller::find($request, ArrayObject::class), JSON_THROW_ON_ERROR) . Matched::of($request)->route->path);
            }
        };
        $services = new class ($handler) implements ContainerInterface {
            public function __construct(private readonly RequestHandlerInterface $handler) {}

            #[Override]
            public function get(string $id): RequestHandlerInterface
            {
                return $this->handler;
            }

            #[Override]
            public function has(string $id): bool
            {
                return true;
            }
        };
        $router = new Router(new Routes(new Route('GET', '/a', Show::class, $access)), $services, new BareRefusals(new Psr17Factory()));

        self::assertSame('{"0":"anna"}/a', (string) $router->handle(new ServerRequest('GET', '/a', ['User' => 'anna']))->getBody());
        self::assertSame('null/a', (string) $router->handle(new ServerRequest('GET', '/a'))->getBody());
    }

    public function testWhoAsksIsOfTheClassTheHandlerExpects(): void
    {
        $anna = new stdClass();
        $request = (new ServerRequest('GET', '/a'))->withAttribute(Caller::class, new Caller($anna));

        self::assertSame($anna, Caller::of($request, stdClass::class));
        self::assertSame($anna, Caller::find($request, stdClass::class));
        self::assertNull(Caller::find(new ServerRequest('GET', '/a'), stdClass::class));

        $this->expectExceptionObject(new LogicException('The access of the address tells who asks by stdClass, and not by ArrayObject.'));
        Caller::find($request, ArrayObject::class);
    }

    public function testAnAddressForGuestsHasNobodyToTell(): void
    {
        $this->expectExceptionObject(new LogicException('The access of the address has not told who asks: stdClass is expected.'));
        Caller::of(new ServerRequest('GET', '/a'), stdClass::class);
    }

    public function testAWrongHandler(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('stdClass is no Psr\Http\Server\RequestHandlerInterface.');
        self::router()->handle(new ServerRequest('GET', '/wrong'));
    }

    public function testARequestPastTheRouter(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('The request has not come through the router.');
        Matched::of(new ServerRequest('GET', '/'));
    }

    private static function router(): Router
    {
        $services = new class implements ContainerInterface {
            #[Override]
            public function get(string $id): object
            {
                return match ($id) {
                    Show::class => new Show(),
                    ByHeader::class => new ByHeader(),
                    stdClass::class => new stdClass(),
                    default => throw new LogicException("{$id} is not to be made."),
                };
            }

            #[Override]
            public function has(string $id): bool
            {
                return true;
            }
        };

        return new Router(new Routes(
            new Route('GET', '/open/{id}', Show::class, new ForEveryone()),
            new Route('GET', '/closed/{id}', Show::class, ByHeader::class),
            new Route('GET', '/broken', RequestHandlerInterface::class, ByHeader::class),
            new Route('GET', '/wrong', stdClass::class, new ForEveryone()), // @phpstan-ignore argument.type
        ), $services, new BareRefusals(new Psr17Factory()));
    }
}

final readonly class Show implements RequestHandlerInterface
{
    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $matched = Matched::of($request);

        return new Response(200, [], (explode('/', $matched->route->path)[1] ?? '') . ' ' . ($matched->parameters['id'] ?? ''));
    }
}
final readonly class ByHeader implements Access
{
    #[Override]
    public function decide(ServerRequestInterface $request): Decision
    {
        return match ($request->getHeaderLine('User')) {
            '' => Decision::Unauthenticated,
            Matched::of($request)->parameters['id'] ?? '' => Decision::Allowed,
            default => Decision::Forbidden,
        };
    }
}
