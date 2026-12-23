<?php

declare(strict_types=1);

namespace EugeneErg\Router\Tests;

use EugeneErg\Router\Decision;
use EugeneErg\Router\SharedSecret;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(SharedSecret::class)]
final class SharedSecretTest extends TestCase
{
    /** @param array<string, string> $headers */
    #[DataProvider('provideOnlyTheSecretOpensCases')]
    public function testOnlyTheSecretOpens(Decision $expected, ?string $secret, array $headers): void
    {
        self::assertSame($expected, (new SharedSecret('X-Token', $secret))->decide(new ServerRequest('GET', '/', $headers)));
    }

    /** @return iterable<string, array{Decision, null|string, array<string, string>}> */
    public static function provideOnlyTheSecretOpensCases(): iterable
    {
        yield 'the secret' => [Decision::Allowed, 'abc', ['x-token' => 'abc']];

        yield 'another' => [Decision::Forbidden, 'abc', ['X-Token' => 'abd']];

        yield 'another header' => [Decision::Forbidden, 'abc', ['Token' => 'abc']];

        yield 'nothing is told' => [Decision::Forbidden, 'abc', []];

        yield 'the setting is forgotten' => [Decision::Forbidden, null, []];

        yield 'the setting is empty' => [Decision::Forbidden, '', ['X-Token' => '']];
    }
}
