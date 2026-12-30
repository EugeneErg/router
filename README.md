# eugene-erg/router

Routes for PSR-7 and PSR-15. Nobody forgets to say who may open an address, and the order of the routes does not matter.

```bash
composer require eugene-erg/router
```

PHP 8.3+, no framework.

## Routes

```php
use EugeneErg\Router\{BareRefusals, ForEveryone, Route, Router, Routes};

$routes = new Routes(
    new Route('GET', '/health', Health::class, new ForEveryone()),
    new Route('POST', '/webhooks/payment', PaymentWebhook::class, BySignature::class),
    new Route('GET', '/orders/{id}/files/{file}', DownloadFile::class, OwnerOfOrder::class),
);

$router = new Router($routes, $container, new BareRefusals($responseFactory));
$response = $router->handle($request);
```

- **The last argument says who may open the address**, and there is no default. `new ForEveryone()` says aloud that it is open to all.
- **A handler is a PSR-15 `RequestHandlerInterface`**, named by its class. A PSR-11 container makes it when the address is opened, and not when the access is refused.
- **The order does not matter.** What is written wins over a parameter, from the left to the right: `/orders/new` is never taken for `/orders/{id}`. Two routes for the same requests are an error at once.
- **A parameter takes a whole segment** and is any text, decoded: `a%2Fb` is `a/b`. What the text may be is for the handler to check, with [assert-http](https://github.com/EugeneErg/assert-http), say.
- `HEAD` goes to the route of `GET`. A slash at the end is another address.

```php
final readonly class DownloadFile implements RequestHandlerInterface
{
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        ['id' => $id, 'file' => $file] = Matched::of($request)->parameters;
        // …
    }
}
```

## Groups

Who may open an address divides them better than anything else: those for guests, for users, for administrators. Give each a file of its own:

```php
final readonly class UserRoutes implements RouteGroup
{
    public function define(Group $routes): void
    {
        $routes->get('/orders', ListOrders::class);
        $routes->post('/orders', AddOrder::class);
        $routes->get('/orders/{id}', ShowOrder::class);
    }
}

$routes = new Routes(
    ...Group::of(new ForEveryone(), new GuestRoutes()),
    ...Group::of(SignedIn::class, new UserRoutes()),
    ...Group::of(AdminOnly::class, new AdminRoutes()),
    ...[new Route('POST', '/webhooks/payment', PaymentWebhook::class, BySignature::class)],
);
```

The access is said once, and there is no group without it.

## Access

```php
final readonly class BySignature implements Access
{
    public function __construct(private PaymentSettings $settings) {}

    public function decide(ServerRequestInterface $request): Decision
    {
        $signature = hash_hmac('sha256', (string) $request->getBody(), $this->settings->key->reveal());

        return hash_equals($signature, $request->getHeaderLine('X-Signature')) ? Decision::Allowed : Decision::Forbidden;
    }
}
```

`Decision::Unauthenticated` is 401, `Decision::Forbidden` is 403. The parameters of the address are in `Matched::of($request)` here too.

### Who asks

An access that has found out who asks gives him to the handler, so nobody looks for him again:

```php
final readonly class SignedIn implements Access
{
    public function __construct(private Users $users) {}

    public function decide(ServerRequestInterface $request): Caller|Decision
    {
        $user = $this->users->byToken($request->getHeaderLine('Authorization'));

        return $user === null ? Decision::Unauthenticated : new Caller($user);
    }
}

$user = Caller::of($request, User::class);     // in the handler
```

Is an address open to a guest too? Let its access answer `Decision::Allowed` for him, and take `Caller::find()`: null is a guest.

### Another server

For another server of yours there is a ready one, which knows it by a secret in a header:

```php
new Route('POST', '/internal/visits', StoreVisit::class, new SharedSecret('X-Internal-Token', $secret))
```

Without a secret, `null` or empty, the address is closed to all: a setting forgotten does not open it.

## Refusals

`BareRefusals` answers 401, 403, 404 and 405 with a status alone (405 names the methods in `Allow`). Implement `Refusals` to answer in your format, or to add `WWW-Authenticate` to 401.

## Check

Classes of routes are not loaded before their addresses are opened. `$routes->problems()` tells which of them are no handlers and no accesses: ask it in a test.

## What is promised

Only a major version changes the classes without `@internal`: their methods, the names of the parameters, and which address a request comes to. `Access`, `Refusals` and `RouteGroup` are for you to implement, so they get no new methods in a minor version, and `Decision` no new cases. The texts of the errors may change.

## Development

```bash
composer check   # code style, PHPStan at the highest level, tests, mutation tests
```
